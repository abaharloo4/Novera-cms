import { useEffect, useMemo, useRef, useState } from 'react';
import { X } from 'lucide-react';
import { findNodeById, useBuilderStore } from '../store/useBuilderStore';
import type { BlockMetadata, BridgeMessage, BuilderNode, NoveraBuilderSDK } from '../types';
import { MediaPickerModal } from './MediaPickerModal';
import { CanvasFrame } from './editor/CanvasFrame';
import { InspectorPanel } from './editor/InspectorPanel';
import { LibraryPanel } from './editor/LibraryPanel';
import { Topbar } from './editor/Topbar';

interface EditorAppProps {
    documentTitle: string;
    blocks: BlockMetadata[];
    sdk: NoveraBuilderSDK;
    previewUrl?: string;
    renderUrl?: string;
    mediaListUrl?: string;
    mediaUploadUrl?: string;
    csrfToken?: string;
    onSaveDraft?: (isAutosave?: boolean) => Promise<void>;
    onPublish?: () => Promise<void>;
}

export function EditorApp({
    documentTitle,
    blocks,
    sdk,
    previewUrl,
    renderUrl,
    mediaListUrl,
    mediaUploadUrl,
    csrfToken,
    onSaveDraft,
    onPublish,
}: EditorAppProps) {
    const {
        document: doc,
        selectedNodeId,
        viewport,
        styleState,
        direction,
        editorMode,
        isDirty,
        undoStack,
        redoStack,
        selectNode,
        setViewport,
        setStyleState,
        setEditorMode,
        addChildNode,
        updateNodeSetting,
        updateNodeResponsiveStyle,
        updateDocumentMeta,
        moveNode,
        reorderNodes,
        removeNode,
        undo,
        redo,
    } = useBuilderStore();

    const [, setSdkTick] = useState(0);
    useEffect(() => sdk.subscribe(() => setSdkTick((t) => t + 1)), [sdk]);

    const [search, setSearch] = useState('');
    const [leftTab, setLeftTab] = useState<'blocks' | 'layers'>('blocks');
    const [statusMessage, setStatusMessage] = useState<string | null>(null);
    const [tokensOpen, setTokensOpen] = useState(false);
    const [mediaTargetKey, setMediaTargetKey] = useState<string | null>(null);
    const iframeRef = useRef<HTMLIFrameElement | null>(null);

    const allBlocks = useMemo(() => {
        const map = new Map<string, BlockMetadata>();
        for (const b of blocks) map.set(b.type, b);
        for (const b of sdk.getExtraBlocks()) map.set(b.type, b);
        return Array.from(map.values());
    }, [blocks, sdk, doc]);

    const runAction = async (action: (() => Promise<void>) | undefined, successText: string) => {
        if (!action) return;
        try {
            setStatusMessage('در حال ذخیره...');
            await action();
            setStatusMessage(successText);
            window.setTimeout(() => setStatusMessage(null), 2500);
        } catch (err) {
            setStatusMessage(`خطا: ${err instanceof Error ? err.message : 'نامشخص'}`);
        }
    };

    useEffect(() => {
        if (!isDirty || !onSaveDraft) return;
        const timer = window.setTimeout(() => {
            void onSaveDraft(true).catch(() => undefined);
        }, 5000);
        return () => window.clearTimeout(timer);
    }, [isDirty, doc, onSaveDraft]);

    useEffect(() => {
        const onMessage = (event: MessageEvent<BridgeMessage>) => {
            if (event.source !== iframeRef.current?.contentWindow) {
                return;
            }
            if (event.data?.kind === 'NOVERA_SELECT_NODE') {
                selectNode(event.data.payload.nodeId);
            } else if (event.data?.kind === 'NOVERA_INLINE_EDIT') {
                const { nodeId, field, value } = event.data.payload;
                updateNodeSetting(nodeId, field, value);
            }
        };
        window.addEventListener('message', onMessage);
        return () => window.removeEventListener('message', onMessage);
    }, [selectNode, updateNodeSetting]);

    const selectedNode = useMemo(
        () => (selectedNodeId ? findNodeById(doc.sections, selectedNodeId) : null),
        [doc.sections, selectedNodeId],
    );

    const selectedMeta = useMemo(
        () => (selectedNode ? allBlocks.find((b) => b.type === selectedNode.type) : undefined),
        [allBlocks, selectedNode],
    );

    const filteredBlocks = useMemo(
        () => allBlocks.filter((b) => b.label.includes(search) || b.type.includes(search.toLowerCase())),
        [allBlocks, search],
    );

    const tokens = (doc.meta?.tokens as Record<string, string> | undefined) ?? {};

    const handleAddBlock = (meta: BlockMetadata) => {
        const defaults: Record<string, unknown> = {};
        for (const [key, field] of Object.entries(meta.settings_schema)) {
            if (field.default !== undefined) defaults[key] = field.default;
        }
        const newNode: BuilderNode = {
            id: `n_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 6)}`,
            type: meta.type,
            schema_version: meta.schema_version,
            settings: defaults,
            style: {},
            children: [],
        };
        const targetParent =
            meta.type === 'section'
                ? null
                : selectedNode && (selectedNode.type === 'section' || selectedNode.type === 'container')
                  ? selectedNode.id
                  : (doc.sections[0]?.id ?? null);
        addChildNode(targetParent, newNode);
    };

    const readNodeStyleValue = (prop: string): string => {
        if (!selectedNode) return '';
        const st = selectedNode.style ?? {};
        if (styleState === 'hover') {
            const hoverMap = st.hover as Record<string, unknown> | undefined;
            return hoverMap?.[prop] !== undefined ? String(hoverMap[prop]) : '';
        }
        const val = st[prop];
        if (typeof val === 'object' && val !== null) {
            const obj = val as Record<string, unknown>;
            return obj[viewport] !== undefined ? String(obj[viewport]) : '';
        }
        return viewport === 'desktop' && val !== undefined ? String(val) : '';
    };

    const topbarSlots = sdk.getSlots('topbar.actions');
    const inspectorSlots = sdk.getSlots('inspector.tabs');
    const sidebarSlots = sdk.getSlots('sidebar.panels');
    const hasPro = sdk.getExtraBlocks().length > 0 || topbarSlots.length > 0;
    const freeBlocks = filteredBlocks.filter((b) => !b.type.startsWith('pro.'));
    const proBlocks = filteredBlocks.filter((b) => b.type.startsWith('pro.'));

    return (
        <div dir="rtl" className="flex h-screen flex-col bg-[#F4F6FA] text-[#111521]">
            <Topbar
                documentTitle={documentTitle}
                hasPro={hasPro}
                isDirty={isDirty}
                canUndo={undoStack.length > 0}
                canRedo={redoStack.length > 0}
                viewport={viewport}
                editorMode={editorMode}
                statusMessage={statusMessage}
                previewUrl={previewUrl}
                topbarSlots={topbarSlots}
                onUndo={undo}
                onRedo={redo}
                onViewportChange={setViewport}
                onToggleMode={() => setEditorMode(editorMode === 'simple' ? 'advanced' : 'simple')}
                onOpenTokens={() => setTokensOpen(true)}
                onSaveDraft={() => void runAction(() => onSaveDraft?.(false) ?? Promise.resolve(), 'پیش‌نویس ذخیره شد')}
                onPublish={() => void runAction(onPublish, 'منتشر شد')}
            />

            <div className="flex min-h-0 flex-1">
                <LibraryPanel
                    leftTab={leftTab}
                    search={search}
                    freeBlocks={freeBlocks}
                    proBlocks={proBlocks}
                    hasPro={hasPro}
                    sections={doc.sections ?? []}
                    selectedNodeId={selectedNodeId}
                    sidebarSlots={sidebarSlots}
                    onTabChange={setLeftTab}
                    onSearchChange={setSearch}
                    onAddBlock={handleAddBlock}
                    onSelectNode={selectNode}
                    onReorderNodes={reorderNodes}
                />

                <CanvasFrame
                    iframeRef={iframeRef}
                    doc={doc}
                    selectedNodeId={selectedNodeId}
                    direction={direction}
                    viewport={viewport}
                    tokens={tokens}
                    renderUrl={renderUrl}
                    csrfToken={csrfToken}
                    onDropBlockType={(blockType) => {
                        const meta = allBlocks.find((b) => b.type === blockType);
                        if (meta) handleAddBlock(meta);
                    }}
                />

                <InspectorPanel
                    selectedNode={selectedNode}
                    selectedMeta={selectedMeta}
                    viewport={viewport}
                    styleState={styleState}
                    inspectorSlots={inspectorSlots}
                    readStyleValue={readNodeStyleValue}
                    onMoveNode={moveNode}
                    onRemoveNode={removeNode}
                    onUpdateSetting={updateNodeSetting}
                    onUpdateStyle={(nodeId, prop, value) =>
                        updateNodeResponsiveStyle(nodeId, prop, value, viewport, styleState)
                    }
                    onStyleStateChange={setStyleState}
                    onOpenMedia={setMediaTargetKey}
                />
            </div>

            <MediaPickerModal
                open={mediaTargetKey !== null}
                mediaListUrl={mediaListUrl}
                mediaUploadUrl={mediaUploadUrl}
                csrfToken={csrfToken}
                onSelect={(item) => {
                    if (selectedNode && mediaTargetKey) {
                        updateNodeSetting(selectedNode.id, mediaTargetKey, item.url);
                    }
                }}
                onClose={() => setMediaTargetKey(null)}
            />

            {tokensOpen && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-end bg-black/30"
                    role="dialog"
                    aria-modal="true"
                    aria-label="توکن‌های طراحی صفحه"
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') setTokensOpen(false);
                    }}
                >
                    <div className="h-full w-80 max-w-full space-y-4 border-s border-stone-200 bg-white p-5 shadow-2xl">
                        <div className="flex items-center justify-between border-b border-stone-200 pb-3">
                            <h3 className="text-sm font-bold">توکن‌های طراحی صفحه</h3>
                            <button
                                type="button"
                                aria-label="بستن"
                                onClick={() => setTokensOpen(false)}
                                className="cursor-pointer rounded p-1 hover:bg-stone-100"
                            >
                                <X className="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                        {(['primary', 'bg', 'surface', 'text'] as const).map((tokenKey) => (
                            <label key={tokenKey} className="block text-xs">
                                <span className="mb-1 block font-mono text-stone-600">--nv-color-{tokenKey}</span>
                                <input
                                    type="text"
                                    value={tokens[tokenKey] ?? ''}
                                    placeholder={tokenKey === 'primary' ? '#6658E8' : '#FFFFFF'}
                                    onChange={(e) =>
                                        updateDocumentMeta('tokens', {
                                            ...tokens,
                                            [tokenKey]: e.target.value,
                                        })
                                    }
                                    className="w-full rounded border border-stone-300 px-2.5 py-1.5 text-sm"
                                />
                            </label>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}
