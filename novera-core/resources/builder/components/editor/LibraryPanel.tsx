import { useEffect, useState } from 'react';
import { Layers, Lock, Star } from 'lucide-react';
import type { BlockMetadata, BuilderNode, EditorMode, SlotRegistration } from '../../types';
import { ErrorBoundary } from '../ErrorBoundary';
import { LayersTree } from './LayersTree';
import { Tooltip } from './Tooltip';
import { WidgetIcon } from './WidgetIcon';
import { CATEGORY_LABELS, PRO_SHOWCASE_BLOCKS, TECHNICAL_BLOCK_TYPES } from './constants';
import { AccordionSection } from './controls/AccordionSection';
import type { LayerContextActionId } from './layers/contextMenuUtils';

interface LibraryPanelProps {
    leftTab: 'blocks' | 'layers';
    editorMode?: EditorMode;
    search: string;
    freeBlocks: BlockMetadata[];
    proBlocks: BlockMetadata[];
    hasPro: boolean;
    hasNodeClipboard?: boolean;
    hasStyleClipboard?: boolean;
    sections: BuilderNode[];
    selectedNodeId: string | null;
    sidebarSlots: SlotRegistration[];
    onTabChange: (tab: 'blocks' | 'layers') => void;
    onSearchChange: (value: string) => void;
    onAddBlock: (meta: BlockMetadata) => void;
    onSelectNode: (id: string) => void;
    onReorderNodes: (dragId: string, targetId: string) => void;
    onLayerContextAction?: (node: BuilderNode, actionId: LayerContextActionId) => void;
    onRenameNode?: (nodeId: string, label: string) => void;
}

const FREE_CATEGORY_ORDER = ['layout', 'basic', 'media'] as const;
const FAVORITES_STORAGE_KEY = 'novera.builder.favorite_widgets';

function loadFavoriteWidgets(): string[] {
    if (typeof window === 'undefined') return [];
    try {
        const raw = window.localStorage.getItem(FAVORITES_STORAGE_KEY);
        const parsed = raw ? (JSON.parse(raw) as unknown) : [];
        return Array.isArray(parsed) ? parsed.filter((item): item is string => typeof item === 'string') : [];
    } catch {
        return [];
    }
}

export function LibraryPanel({
    leftTab,
    editorMode = 'advanced',
    search,
    freeBlocks,
    proBlocks,
    hasPro,
    hasNodeClipboard = false,
    hasStyleClipboard = false,
    sections,
    selectedNodeId,
    sidebarSlots,
    onTabChange,
    onSearchChange,
    onAddBlock,
    onSelectNode,
    onReorderNodes,
    onLayerContextAction,
    onRenameNode,
}: LibraryPanelProps) {
    const [favorites, setFavorites] = useState<string[]>(() => loadFavoriteWidgets());

    useEffect(() => {
        if (typeof window === 'undefined') return;
        try {
            window.localStorage.setItem(FAVORITES_STORAGE_KEY, JSON.stringify(favorites));
        } catch {
            // Ignore storage quota errors
        }
    }, [favorites]);

    const toggleFavorite = (type: string) => {
        setFavorites((prev) => (prev.includes(type) ? prev.filter((item) => item !== type) : [...prev, type]));
    };

    const visibleFreeBlocks = freeBlocks
        .filter((b) => b.type !== 'section')
        .filter((b) => (editorMode === 'simple' ? !TECHNICAL_BLOCK_TYPES.has(b.type) : true));

    const favoriteBlocks = visibleFreeBlocks.filter((b) => favorites.includes(b.type));

    const groupedFree: Record<string, BlockMetadata[]> = {};
    for (const block of visibleFreeBlocks) {
        const cat = block.category || 'basic';
        if (!groupedFree[cat]) groupedFree[cat] = [];
        groupedFree[cat].push(block);
    }

    const orderedCategories = [
        ...FREE_CATEGORY_ORDER.filter((cat) => (groupedFree[cat]?.length ?? 0) > 0),
        ...Object.keys(groupedFree).filter((cat) => !FREE_CATEGORY_ORDER.includes(cat as (typeof FREE_CATEGORY_ORDER)[number])),
    ];

    return (
        <aside className="flex w-72 flex-col border-e border-stone-200 bg-white p-3">
            <div className="mb-3 grid grid-cols-2 gap-1 rounded bg-stone-100 p-1 text-xs">
                <Tooltip label="کتابخانه بلوک‌ها و ویجت‌ها">
                    <button
                        type="button"
                        onClick={() => onTabChange('blocks')}
                        className={`w-full cursor-pointer rounded py-1 ${
                            leftTab === 'blocks' ? 'bg-white font-semibold shadow-xs' : 'text-stone-600'
                        }`}
                    >
                        بلوک‌ها
                    </button>
                </Tooltip>
                <Tooltip label="ساختار درختی لایه‌ها و راست‌کلیک">
                    <button
                        type="button"
                        onClick={() => onTabChange('layers')}
                        className={`inline-flex w-full cursor-pointer items-center justify-center gap-1 rounded py-1 ${
                            leftTab === 'layers' ? 'bg-white font-semibold shadow-xs' : 'text-stone-600'
                        }`}
                    >
                        <Layers className="h-3.5 w-3.5" aria-hidden="true" />
                        لایه‌ها
                    </button>
                </Tooltip>
            </div>

            {leftTab === 'blocks' ? (
                <>
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => onSearchChange(e.target.value)}
                        placeholder="جست‌وجوی ویجت..."
                        aria-label="جست‌وجوی ویجت"
                        className="mb-2 w-full rounded border border-stone-300 px-2.5 py-1.5 text-sm focus:border-[#6658E8] focus:outline-none"
                    />
                    <div className="flex-1 overflow-y-auto pe-0.5">
                        {favoriteBlocks.length > 0 && (
                            <AccordionSection title="علاقه‌مندی‌ها" defaultOpen>
                                <div className="grid grid-cols-2 gap-1.5">
                                    {favoriteBlocks.map((meta) => (
                                        <div key={`fav-${meta.type}`} className="relative">
                                            <Tooltip label={`افزودن یا کشیدن ${meta.label}`} position="top">
                                                <button
                                                    type="button"
                                                    draggable
                                                    onDragStart={(e) => e.dataTransfer.setData('application/novera-block', meta.type)}
                                                    onClick={() => onAddBlock(meta)}
                                                    className="flex h-18 w-full cursor-pointer flex-col items-center justify-center gap-1.5 rounded border border-amber-300 bg-amber-50/40 px-1.5 py-2 text-center text-[11px] font-medium text-[#111521] transition-colors hover:border-[#6658E8]"
                                                >
                                                    <WidgetIcon type={meta.type} className="h-5 w-5 text-amber-600" />
                                                    <span className="line-clamp-2 leading-tight">{meta.label}</span>
                                                </button>
                                            </Tooltip>
                                            <button
                                                type="button"
                                                aria-label={`حذف ${meta.label} از علاقه‌مندی‌ها`}
                                                onClick={() => toggleFavorite(meta.type)}
                                                className="absolute start-1 top-1 cursor-pointer rounded p-0.5 text-amber-500 hover:bg-white"
                                            >
                                                <Star className="h-3 w-3 fill-amber-400" aria-hidden="true" />
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            </AccordionSection>
                        )}
                        {orderedCategories.map((cat) => (
                            <AccordionSection
                                key={cat}
                                title={CATEGORY_LABELS[cat] ?? cat}
                                defaultOpen={cat !== 'media' || search.trim() !== ''}
                            >
                                <div className="grid grid-cols-2 gap-1.5">
                                    {groupedFree[cat].map((meta) => {
                                        const isFav = favorites.includes(meta.type);
                                        return (
                                            <div key={meta.type} className="group relative">
                                                <Tooltip label={`افزودن یا کشیدن ${meta.label}`} position="top">
                                                    <button
                                                        type="button"
                                                        draggable
                                                        onDragStart={(e) => e.dataTransfer.setData('application/novera-block', meta.type)}
                                                        onClick={() => onAddBlock(meta)}
                                                        className="flex h-18 w-full cursor-pointer flex-col items-center justify-center gap-1.5 rounded border border-[#D5DCE6] bg-white px-1.5 py-2 text-center text-[11px] font-medium text-[#111521] transition-colors hover:border-[#6658E8] hover:bg-[#6658E8]/5 hover:text-[#6658E8]"
                                                    >
                                                        <WidgetIcon type={meta.type} className="h-5 w-5 text-stone-600" />
                                                        <span className="line-clamp-2 leading-tight">{meta.label}</span>
                                                    </button>
                                                </Tooltip>
                                                <button
                                                    type="button"
                                                    aria-label={isFav ? `حذف ${meta.label} از علاقه‌مندی‌ها` : `افزودن ${meta.label} به علاقه‌مندی‌ها`}
                                                    aria-pressed={isFav}
                                                    onClick={() => toggleFavorite(meta.type)}
                                                    className={`absolute start-1 top-1 cursor-pointer rounded p-0.5 transition-opacity hover:bg-stone-100 ${
                                                        isFav ? 'text-amber-500 opacity-100' : 'text-stone-400 opacity-0 group-hover:opacity-100 focus:opacity-100'
                                                    }`}
                                                >
                                                    <Star className={`h-3 w-3 ${isFav ? 'fill-amber-400' : ''}`} aria-hidden="true" />
                                                </button>
                                            </div>
                                        );
                                    })}
                                </div>
                            </AccordionSection>
                        ))}

                        <AccordionSection title={CATEGORY_LABELS.pro} defaultOpen={hasPro}>
                            <div className="grid grid-cols-2 gap-1.5">
                                {hasPro
                                    ? proBlocks.map((meta) => (
                                          <Tooltip key={meta.type} label={`افزودن ${meta.label}`} position="top">
                                              <button
                                                  type="button"
                                                  draggable
                                                  onDragStart={(e) => e.dataTransfer.setData('application/novera-block', meta.type)}
                                                  onClick={() => onAddBlock(meta)}
                                                  className="flex h-18 w-full cursor-pointer flex-col items-center justify-center gap-1.5 rounded border border-[#6658E8]/35 bg-[#6658E8]/5 px-1.5 py-2 text-center text-[11px] font-medium text-[#111521] hover:border-[#6658E8]"
                                              >
                                                  <WidgetIcon type={meta.type} className="h-5 w-5 text-[#6658E8]" />
                                                  <span className="line-clamp-2 leading-tight">{meta.label}</span>
                                              </button>
                                          </Tooltip>
                                      ))
                                    : PRO_SHOWCASE_BLOCKS.map((item) => (
                                          <Tooltip key={item.type} label="این ویجت در نسخه صفحه‌ساز پرو فعال می‌شود" position="top">
                                              <div className="relative flex h-18 w-full flex-col items-center justify-center gap-1.5 rounded border border-dashed border-stone-300 bg-stone-50 px-1.5 py-2 text-center text-[11px] text-stone-500">
                                                  <Lock className="absolute end-1 top-1 h-3 w-3 text-amber-700" aria-hidden="true" />
                                                  <WidgetIcon type={item.type} className="h-5 w-5 text-stone-400" />
                                                  <span className="line-clamp-2 leading-tight">{item.label}</span>
                                              </div>
                                          </Tooltip>
                                      ))}
                            </div>
                        </AccordionSection>
                    </div>
                </>
            ) : (
                <div className="flex-1 overflow-y-auto">
                    <LayersTree
                        nodes={sections ?? []}
                        selectedId={selectedNodeId}
                        showNodeIds={editorMode === 'advanced'}
                        hasNodeClipboard={hasNodeClipboard}
                        hasStyleClipboard={hasStyleClipboard}
                        onSelect={onSelectNode}
                        onReorder={onReorderNodes}
                        onContextAction={onLayerContextAction}
                        onRenameNode={onRenameNode}
                    />
                </div>
            )}

            {sidebarSlots.map((slot) => {
                const SlotComp = slot.component;
                return (
                    <ErrorBoundary key={slot.id} label={slot.source}>
                        <div className="mt-3 border-t border-stone-200 pt-3">
                            <SlotComp />
                        </div>
                    </ErrorBoundary>
                );
            })}
        </aside>
    );
}
