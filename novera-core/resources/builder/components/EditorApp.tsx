import { useEffect, useMemo, useRef, useState } from 'react';
import { X } from 'lucide-react';
import { findNodeById, useBuilderStore } from '../store/useBuilderStore';
import type { BlockMetadata, BridgeMessage, BuilderNode, NoveraBuilderSDK } from '../types';
import { MediaPickerModal } from './MediaPickerModal';
import { CanvasFrame } from './editor/CanvasFrame';
import { ElementorImportModal } from './editor/ElementorImportModal';
import { FinderModal } from './editor/FinderModal';
import { HistoryDrawer } from './editor/HistoryDrawer';
import { InspectorPanel } from './editor/InspectorPanel';
import { LibraryPanel } from './editor/LibraryPanel';
import { SiteSettingsDrawer } from './editor/SiteSettingsDrawer';
import { TemplateLibraryModal } from './editor/TemplateLibraryModal';
import { Topbar } from './editor/Topbar';
import { buildSectionFromPreset } from './editor/presets/presetUtils';
import { LayerContextMenu } from './editor/layers/LayerContextMenu';
import { buildLayerContextActions, type LayerContextActionId } from './editor/layers/contextMenuUtils';

interface EditorAppProps {
    documentTitle: string;
    blocks: BlockMetadata[];
    sdk: NoveraBuilderSDK;
    previewUrl?: string;
    renderUrl?: string;
    lockHeartbeatUrl?: string;
    lockTakeOverUrl?: string;
    previewTokenUrl?: string;
    mediaListUrl?: string;
    mediaUploadUrl?: string;
    elementorPreviewUrl?: string;
    elementorImportUrl?: string;
    revisionsUrl?: string;
    csrfToken?: string;
    onSaveDraft?: (isAutosave?: boolean) => Promise<void>;
    onPublish?: () => Promise<Record<string, unknown> | undefined>;
}

export function EditorApp({
    documentTitle,
    blocks,
    sdk,
    previewUrl,
    renderUrl,
    lockHeartbeatUrl,
    lockTakeOverUrl,
    previewTokenUrl,
    mediaListUrl,
    mediaUploadUrl,
    elementorPreviewUrl,
    elementorImportUrl,
    revisionsUrl,
    csrfToken,
    onSaveDraft,
    onPublish,
}: EditorAppProps) {
    const {
        document: doc,
        selectedNodeId,
        clipboardNode,
        clipboardStyle,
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
        setDocument,
        addChildNode,
        duplicateNode,
        copyNode,
        pasteNode,
        copyStyle,
        pasteStyle,
        resetNodeStyle,
        renameNode,
        toggleNodeLock,
        toggleNodeVisibility,
        updateNodeBreakpointVisibility,
        updateNodeCustomMeta,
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
    const [qualityWarnings, setQualityWarnings] = useState<Array<{ node_id: string; code: string; message: string }>>([]);
    const [lockConflictHolder, setLockConflictHolder] = useState<string | null>(null);
    const [tokensOpen, setTokensOpen] = useState(false);
    const [templatesOpen, setTemplatesOpen] = useState(false);
    const [elementorOpen, setElementorOpen] = useState(false);
    const [historyOpen, setHistoryOpen] = useState(false);
    const [customViewportWidth, setCustomViewportWidth] = useState<number | null>(null);
    const [finderOpen, setFinderOpen] = useState(false);
    const [canvasMenu, setCanvasMenu] = useState<{ nodeId: string; x: number; y: number } | null>(null);
    const [renameModal, setRenameModal] = useState<{ nodeId: string; value: string } | null>(null);
    const [mediaTargetKey, setMediaTargetKey] = useState<string | null>(null);
    const [recoverableDoc, setRecoverableDoc] = useState<typeof doc | null>(null);
    const iframeRef = useRef<HTMLIFrameElement | null>(null);
    const recoveryKey = `novera.builder.recovery.${documentTitle}`;

    useEffect(() => {
        if (typeof window === 'undefined') return;
        try {
            const raw = window.localStorage.getItem(recoveryKey);
            if (!raw) return;
            const parsed = JSON.parse(raw) as { document?: typeof doc };
            if (parsed?.document && Array.isArray(parsed.document.sections)) {
                setRecoverableDoc(parsed.document);
            }
        } catch {
            // Ignore malformed local recovery data
        }
    }, [recoveryKey]);

    useEffect(() => {
        if (typeof window === 'undefined') return;
        try {
            if (isDirty) {
                window.localStorage.setItem(recoveryKey, JSON.stringify({ savedAt: Date.now(), document: doc }));
            } else {
                window.localStorage.removeItem(recoveryKey);
            }
        } catch {
            // Ignore storage quota errors
        }
    }, [isDirty, doc, recoveryKey]);

    const allBlocks = useMemo(() => {
        const map = new Map<string, BlockMetadata>();
        for (const b of blocks) map.set(b.type, b);
        for (const b of sdk.getExtraBlocks()) map.set(b.type, b);
        return Array.from(map.values());
    }, [blocks, sdk, doc]);

    useEffect(() => {
        if (!lockHeartbeatUrl) return;
        const pingLock = async () => {
            try {
                const res = await fetch(lockHeartbeatUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken ?? '' },
                });
                if (res.status === 423) {
                    const data = (await res.json()) as { holder?: { user_name?: string } };
                    setLockConflictHolder(data.holder?.user_name ?? 'کاربر دیگر');
                } else if (res.ok) {
                    setLockConflictHolder(null);
                }
            } catch {
                // Keep editor usable on transient network drop
            }
        };
        void pingLock();
        const interval = window.setInterval(() => void pingLock(), 30000);
        return () => window.clearInterval(interval);
    }, [lockHeartbeatUrl, csrfToken]);

    const handleTakeOverLock = async () => {
        if (!lockTakeOverUrl) return;
        const res = await fetch(lockTakeOverUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken ?? '' },
        });
        if (res.ok) {
            setLockConflictHolder(null);
            setStatusMessage('قفل ویرایش با موفقیت به شما منتقل شد');
            window.setTimeout(() => setStatusMessage(null), 2500);
        }
    };

    const handlePublishWithQuality = async () => {
        if (!onPublish) return;
        try {
            setStatusMessage('در حال انتشار...');
            const data = await onPublish();
            const warnings = Array.isArray(data?.quality_warnings)
                ? (data.quality_warnings as Array<{ node_id: string; code: string; message: string }>)
                : [];
            setQualityWarnings(warnings);
            setStatusMessage(warnings.length > 0 ? `منتشر شد (${warnings.length} هشدار کیفیت)` : 'منتشر شد');
            window.setTimeout(() => setStatusMessage(null), 3500);
        } catch (err) {
            setStatusMessage(`خطا: ${err instanceof Error ? err.message : 'نامشخص'}`);
        }
    };

    void previewTokenUrl;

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
                setCanvasMenu(null);
                selectNode(event.data.payload.nodeId);
            } else if (event.data?.kind === 'NOVERA_CANVAS_CLICK') {
                setCanvasMenu(null);
            } else if (event.data?.kind === 'NOVERA_INLINE_EDIT') {
                const { nodeId, field, value } = event.data.payload;
                updateNodeSetting(nodeId, field, value);
            } else if (event.data?.kind === 'NOVERA_CONTEXT_MENU') {
                const { nodeId, clientX, clientY } = event.data.payload;
                const rect = iframeRef.current?.getBoundingClientRect();
                const x = rect ? rect.left + clientX : clientX;
                const y = rect ? rect.top + clientY : clientY;
                selectNode(nodeId);
                setCanvasMenu({ nodeId, x, y });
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
    const siteFonts = (doc.meta?.fonts as Record<string, string | number> | undefined) ?? {};
    const siteTypography = (doc.meta?.typography as Record<string, string> | undefined) ?? {};
    const siteButtons = (doc.meta?.buttons as Record<string, number> | undefined) ?? {};
    const siteLayout = (doc.meta?.layout as Record<string, number> | undefined) ?? {};
    const siteBreakpoints = (doc.meta?.breakpoints as Record<string, number> | undefined) ?? {};
    const pageSettings = (doc.meta?.page_settings as Record<string, unknown> | undefined) ?? {};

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
        if (styleState !== 'normal') {
            const stateMap = st[styleState] as Record<string, unknown> | undefined;
            return stateMap?.[prop] !== undefined ? String(stateMap[prop]) : '';
        }
        const val = st[prop];
        if (typeof val === 'object' && val !== null) {
            const obj = val as Record<string, unknown>;
            return obj[viewport] !== undefined ? String(obj[viewport]) : '';
        }
        return viewport === 'desktop' && val !== undefined ? String(val) : '';
    };

    useEffect(() => {
        const onKeyDown = (e: KeyboardEvent) => {
            const mod = e.ctrlKey || e.metaKey;
            const target = e.target as HTMLElement | null;
            const typing =
                target?.tagName === 'INPUT' ||
                target?.tagName === 'TEXTAREA' ||
                target?.tagName === 'SELECT' ||
                target?.isContentEditable;

            if (mod && (e.key.toLowerCase() === 'k' || e.key.toLowerCase() === 'e')) {
                e.preventDefault();
                setFinderOpen((open) => !open);
                return;
            }
            if (mod && e.key.toLowerCase() === 's') {
                e.preventDefault();
                void runAction(() => onSaveDraft?.(false) ?? Promise.resolve(), 'پیش‌نویس ذخیره شد');
                return;
            }
            if (mod && e.key.toLowerCase() === 'i') {
                e.preventDefault();
                setLeftTab((prev) => (prev === 'layers' ? 'blocks' : 'layers'));
                return;
            }
            if (mod && e.shiftKey && e.key.toLowerCase() === 'm') {
                e.preventDefault();
                setCustomViewportWidth(null);
                setViewport(viewport === 'desktop' ? 'tablet' : viewport === 'tablet' ? 'mobile' : 'desktop');
                return;
            }
            if (mod && e.key.toLowerCase() === 'p' && previewUrl) {
                e.preventDefault();
                window.open(previewUrl, '_blank', 'noopener,noreferrer');
                return;
            }
            if (typing) return;

            if (mod && e.shiftKey && e.key.toLowerCase() === 'z') {
                e.preventDefault();
                redo();
            } else if (mod && e.key.toLowerCase() === 'z') {
                e.preventDefault();
                undo();
            } else if (mod && e.key.toLowerCase() === 'y') {
                e.preventDefault();
                redo();
            } else if (mod && e.key.toLowerCase() === 'd' && selectedNodeId) {
                e.preventDefault();
                duplicateNode(selectedNodeId);
            } else if (mod && e.shiftKey && e.key.toLowerCase() === 'c' && selectedNodeId) {
                e.preventDefault();
                copyStyle(selectedNodeId);
            } else if (mod && e.shiftKey && e.key.toLowerCase() === 'v' && selectedNodeId) {
                e.preventDefault();
                pasteStyle(selectedNodeId);
            } else if (mod && e.key.toLowerCase() === 'c' && selectedNodeId) {
                copyNode(selectedNodeId);
            } else if (mod && e.key.toLowerCase() === 'v') {
                const targetParent =
                    selectedNode && (selectedNode.type === 'section' || selectedNode.type === 'container')
                        ? selectedNode.id
                        : (doc.sections[0]?.id ?? null);
                pasteNode(targetParent);
            } else if ((e.key === 'Delete' || e.key === 'Backspace') && selectedNodeId && !selectedNode?.locked) {
                removeNode(selectedNodeId);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [selectedNodeId, selectedNode, doc.sections, viewport, previewUrl, undo, redo, duplicateNode, copyStyle, pasteStyle, copyNode, pasteNode, removeNode, setViewport, onSaveDraft]);

    const handleLayerContextAction = (node: BuilderNode, actionId: LayerContextActionId) => {
        switch (actionId) {
            case 'rename':
                setRenameModal({ nodeId: node.id, value: node.label ?? '' });
                break;
            case 'move_up':
                moveNode(node.id, 'up');
                break;
            case 'move_down':
                moveNode(node.id, 'down');
                break;
            case 'duplicate':
                duplicateNode(node.id);
                break;
            case 'copy':
                copyNode(node.id);
                break;
            case 'paste':
                pasteNode(node.type === 'section' || node.type === 'container' ? node.id : (doc.sections[0]?.id ?? null));
                break;
            case 'copy_style':
                copyStyle(node.id);
                break;
            case 'paste_style':
                pasteStyle(node.id);
                break;
            case 'reset_style':
                resetNodeStyle(node.id);
                break;
            case 'save_as_template':
                setTemplatesOpen(true);
                break;
            case 'toggle_lock':
                toggleNodeLock(node.id);
                break;
            case 'toggle_hidden':
                toggleNodeVisibility(node.id);
                break;
            case 'delete':
                removeNode(node.id);
                break;
        }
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
                customViewportWidth={customViewportWidth}
                editorMode={editorMode}
                statusMessage={statusMessage}
                previewUrl={previewUrl}
                topbarSlots={topbarSlots}
                onUndo={undo}
                onRedo={redo}
                onViewportChange={setViewport}
                onCustomViewportWidthChange={setCustomViewportWidth}
                onToggleMode={() => setEditorMode(editorMode === 'simple' ? 'advanced' : 'simple')}
                onOpenFinder={() => setFinderOpen(true)}
                onOpenHistory={() => setHistoryOpen(true)}
                onOpenTemplates={() => setTemplatesOpen(true)}
                onOpenElementorImport={() => setElementorOpen(true)}
                onOpenTokens={() => setTokensOpen(true)}
                onSaveDraft={() => void runAction(() => onSaveDraft?.(false) ?? Promise.resolve(), 'پیش‌نویس ذخیره شد')}
                onPublish={() => void handlePublishWithQuality()}
            />

            {recoverableDoc && (
                <div className="flex items-center justify-between border-b border-indigo-200 bg-indigo-50 px-4 py-2 text-xs text-indigo-900">
                    <span>یک پیش‌نویس ذخیره‌نشده روی این مرورگر پیدا شد. می‌خواهید بازیابی شود؟</span>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => {
                                setDocument(recoverableDoc);
                                setRecoverableDoc(null);
                                setStatusMessage('پیش‌نویس محلی بازیابی شد');
                                window.setTimeout(() => setStatusMessage(null), 2500);
                            }}
                            className="cursor-pointer rounded bg-[#6658E8] px-3 py-1 font-medium text-white hover:bg-[#5345D6]"
                        >
                            بازیابی
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setRecoverableDoc(null);
                                try {
                                    window.localStorage.removeItem(recoveryKey);
                                } catch {
                                    // ignore
                                }
                            }}
                            className="cursor-pointer rounded border border-indigo-300 px-3 py-1 hover:bg-indigo-100"
                        >
                            نادیده‌گرفتن
                        </button>
                    </div>
                </div>
            )}

            {lockConflictHolder && (
                <div className="flex items-center justify-between border-b border-amber-300 bg-amber-50 px-4 py-2 text-xs text-amber-900">
                    <span>این صفحه هم‌زمان توسط «{lockConflictHolder}» در حال ویرایش است.</span>
                    <button
                        type="button"
                        onClick={() => void handleTakeOverLock()}
                        className="cursor-pointer rounded bg-amber-600 px-3 py-1 font-medium text-white hover:bg-amber-700"
                    >
                        گرفتن قفل ویرایش
                    </button>
                </div>
            )}

            {qualityWarnings.length > 0 && (
                <div className="flex items-center justify-between border-b border-sky-200 bg-sky-50 px-4 py-2 text-xs text-sky-900">
                    <div className="flex flex-wrap items-center gap-2">
                        <strong className="font-semibold">هشدارهای کیفیت انتشار:</strong>
                        {qualityWarnings.map((w, idx) => (
                            <span key={`${w.node_id}-${idx}`} className="rounded bg-white px-2 py-0.5 border border-sky-200">
                                {w.message}
                            </span>
                        ))}
                    </div>
                    <button
                        type="button"
                        onClick={() => setQualityWarnings([])}
                        className="cursor-pointer rounded px-2 py-0.5 hover:bg-sky-100"
                    >
                        بستن
                    </button>
                </div>
            )}

            <div className="flex min-h-0 flex-1">
                <LibraryPanel
                    leftTab={leftTab}
                    editorMode={editorMode}
                    search={search}
                    freeBlocks={freeBlocks}
                    proBlocks={proBlocks}
                    hasPro={hasPro}
                    hasNodeClipboard={clipboardNode !== null}
                    hasStyleClipboard={clipboardStyle !== null}
                    sections={doc.sections ?? []}
                    selectedNodeId={selectedNodeId}
                    sidebarSlots={sidebarSlots}
                    onTabChange={setLeftTab}
                    onSearchChange={setSearch}
                    onAddBlock={handleAddBlock}
                    onSelectNode={selectNode}
                    onReorderNodes={reorderNodes}
                    onLayerContextAction={handleLayerContextAction}
                    onRenameNode={renameNode}
                />

                <CanvasFrame
                    iframeRef={iframeRef}
                    doc={doc}
                    selectedNodeId={selectedNodeId}
                    direction={direction}
                    viewport={viewport}
                    customWidth={customViewportWidth}
                    tokens={tokens}
                    fonts={siteFonts}
                    renderUrl={renderUrl}
                    csrfToken={csrfToken}
                    onDropBlockType={(blockType) => {
                        const meta = allBlocks.find((b) => b.type === blockType);
                        if (meta) handleAddBlock(meta);
                    }}
                    onSelectPreset={(presetId) => {
                        addChildNode(null, buildSectionFromPreset(presetId));
                    }}
                />

                <InspectorPanel
                    selectedNode={selectedNode}
                    selectedMeta={selectedMeta}
                    editorMode={editorMode}
                    viewport={viewport}
                    styleState={styleState}
                    inspectorSlots={inspectorSlots}
                    hasStyleClipboard={clipboardStyle !== null}
                    siteTokens={tokens}
                    readStyleValue={readNodeStyleValue}
                    onMoveNode={moveNode}
                    onDuplicateNode={duplicateNode}
                    onCopyStyle={copyStyle}
                    onPasteStyle={pasteStyle}
                    onToggleLock={toggleNodeLock}
                    onToggleHidden={toggleNodeVisibility}
                    onRenameNode={renameNode}
                    onUpdateBreakpointVisibility={updateNodeBreakpointVisibility}
                    onUpdateCustomMeta={updateNodeCustomMeta}
                    onRemoveNode={removeNode}
                    onUpdateSetting={updateNodeSetting}
                    onUpdateStyle={(nodeId, prop, value) =>
                        updateNodeResponsiveStyle(nodeId, prop, value, viewport, styleState)
                    }
                    onStyleStateChange={setStyleState}
                    onOpenMedia={setMediaTargetKey}
                />
            </div>

            <FinderModal
                open={finderOpen}
                blocks={allBlocks}
                sections={doc.sections ?? []}
                onAddBlock={handleAddBlock}
                onSelectNode={selectNode}
                onOpenTokens={() => setTokensOpen(true)}
                onSaveDraft={() => void runAction(() => onSaveDraft?.(false) ?? Promise.resolve(), 'پیش‌نویس ذخیره شد')}
                onClose={() => setFinderOpen(false)}
            />

            {canvasMenu && (() => {
                const targetNode = findNodeById(doc.sections, canvasMenu.nodeId);
                if (!targetNode) return null;
                return (
                    <LayerContextMenu
                        x={canvasMenu.x}
                        y={canvasMenu.y}
                        title={targetNode.label || allBlocks.find((b) => b.type === targetNode.type)?.label || targetNode.type}
                        actions={buildLayerContextActions({
                            nodeId: targetNode.id,
                            isLocked: Boolean(targetNode.locked),
                            isHidden: Boolean(targetNode.hidden),
                            hasNodeClipboard: clipboardNode !== null,
                            hasStyleClipboard: clipboardStyle !== null,
                            isContainer: targetNode.type === 'section' || targetNode.type === 'container',
                        })}
                        onAction={(actionId) => handleLayerContextAction(targetNode, actionId)}
                        onClose={() => setCanvasMenu(null)}
                    />
                );
            })()}

            {renameModal && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                    role="dialog"
                    aria-modal="true"
                    aria-label="تغییر نام لایه"
                    onClick={() => setRenameModal(null)}
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') setRenameModal(null);
                    }}
                >
                    <form
                        className="w-full max-w-xs space-y-3 rounded-lg border border-stone-300 bg-white p-4 shadow-xl"
                        onClick={(e) => e.stopPropagation()}
                        onSubmit={(e) => {
                            e.preventDefault();
                            renameNode(renameModal.nodeId, renameModal.value.trim());
                            setRenameModal(null);
                        }}
                    >
                        <h3 className="text-xs font-bold text-[#111521]">تغییر نام لایه</h3>
                        <input
                            type="text"
                            autoFocus
                            value={renameModal.value}
                            onChange={(e) => setRenameModal({ ...renameModal, value: e.target.value })}
                            placeholder="مثلاً: هیرو صفحه اصلی"
                            className="w-full rounded border border-stone-300 px-2.5 py-1.5 text-sm focus:border-[#6658E8] focus:outline-none"
                        />
                        <div className="flex justify-end gap-2 text-xs">
                            <button
                                type="button"
                                onClick={() => setRenameModal(null)}
                                className="cursor-pointer rounded border border-stone-300 px-3 py-1.5 hover:bg-stone-100"
                            >
                                انصراف
                            </button>
                            <button
                                type="submit"
                                className="cursor-pointer rounded bg-[#6658E8] px-3 py-1.5 font-medium text-white hover:bg-[#5345D6]"
                            >
                                ذخیره نام
                            </button>
                        </div>
                    </form>
                </div>
            )}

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

            <SiteSettingsDrawer
                open={tokensOpen}
                tokens={tokens}
                fonts={siteFonts}
                typography={siteTypography}
                buttons={siteButtons}
                layout={siteLayout}
                breakpoints={siteBreakpoints}
                pageSettings={pageSettings}
                onUpdateTokens={(next) => updateDocumentMeta('tokens', next)}
                onUpdateFonts={(next) => updateDocumentMeta('fonts', next)}
                onUpdateTypography={(next) => updateDocumentMeta('typography', next)}
                onUpdateButtons={(next) => updateDocumentMeta('buttons', next)}
                onUpdateLayout={(next) => updateDocumentMeta('layout', next)}
                onUpdateBreakpoints={(next) => updateDocumentMeta('breakpoints', next)}
                onUpdatePageSettings={(next) => updateDocumentMeta('page_settings', next)}
                onClose={() => setTokensOpen(false)}
            />

            <HistoryDrawer
                open={historyOpen}
                revisionsUrl={revisionsUrl}
                csrfToken={csrfToken}
                onRestore={(restoredDoc, version) => {
                    setDocument(restoredDoc);
                    setStatusMessage(`نسخه ${version} بازیابی شد`);
                    window.setTimeout(() => setStatusMessage(null), 2500);
                }}
                onClose={() => setHistoryOpen(false)}
            />

            <TemplateLibraryModal
                open={templatesOpen}
                csrfToken={csrfToken}
                currentDocument={doc}
                onInsertTemplate={(tplDoc) => {
                    for (const section of tplDoc.sections ?? []) {
                        addChildNode(null, structuredClone(section));
                    }
                }}
                onClose={() => setTemplatesOpen(false)}
            />

            <ElementorImportModal
                open={elementorOpen}
                previewUrl={elementorPreviewUrl}
                importUrl={elementorImportUrl}
                csrfToken={csrfToken}
                onClose={() => setElementorOpen(false)}
            />
        </div>
    );
}
