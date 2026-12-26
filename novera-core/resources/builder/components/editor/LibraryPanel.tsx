import { Layers, Lock, Plus } from 'lucide-react';
import type { BlockMetadata, BuilderNode, SlotRegistration } from '../../types';
import { ErrorBoundary } from '../ErrorBoundary';
import { PRO_SHOWCASE_BLOCKS } from './constants';
import { LayersTree } from './LayersTree';

interface LibraryPanelProps {
    leftTab: 'blocks' | 'layers';
    search: string;
    freeBlocks: BlockMetadata[];
    proBlocks: BlockMetadata[];
    hasPro: boolean;
    sections: BuilderNode[];
    selectedNodeId: string | null;
    sidebarSlots: SlotRegistration[];
    onTabChange: (tab: 'blocks' | 'layers') => void;
    onSearchChange: (value: string) => void;
    onAddBlock: (meta: BlockMetadata) => void;
    onSelectNode: (id: string) => void;
    onReorderNodes: (dragId: string, targetId: string) => void;
}

export function LibraryPanel({
    leftTab,
    search,
    freeBlocks,
    proBlocks,
    hasPro,
    sections,
    selectedNodeId,
    sidebarSlots,
    onTabChange,
    onSearchChange,
    onAddBlock,
    onSelectNode,
    onReorderNodes,
}: LibraryPanelProps) {
    return (
        <aside className="flex w-64 flex-col border-e border-stone-200 bg-white p-3">
            <div className="mb-3 grid grid-cols-2 gap-1 rounded bg-stone-100 p-1 text-xs">
                <button
                    type="button"
                    onClick={() => onTabChange('blocks')}
                    className={`cursor-pointer rounded py-1 ${
                        leftTab === 'blocks' ? 'bg-white font-semibold shadow-xs' : 'text-stone-600'
                    }`}
                >
                    بلوک‌ها
                </button>
                <button
                    type="button"
                    onClick={() => onTabChange('layers')}
                    className={`inline-flex cursor-pointer items-center justify-center gap-1 rounded py-1 ${
                        leftTab === 'layers' ? 'bg-white font-semibold shadow-xs' : 'text-stone-600'
                    }`}
                >
                    <Layers className="h-3.5 w-3.5" aria-hidden="true" />
                    لایه‌ها
                </button>
            </div>

            {leftTab === 'blocks' ? (
                <>
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => onSearchChange(e.target.value)}
                        placeholder="جست‌وجوی بلوک..."
                        aria-label="جست‌وجوی بلوک"
                        className="mb-3 w-full rounded border border-stone-300 px-2.5 py-1.5 text-sm focus:border-[#6658E8] focus:outline-none"
                    />
                    <div className="flex-1 space-y-3 overflow-y-auto">
                        <div className="space-y-1.5">
                            <div className="text-[11px] font-semibold text-stone-500">بلوک‌های رایگان</div>
                            {freeBlocks.map((meta) => (
                                <button
                                    key={meta.type}
                                    type="button"
                                    draggable
                                    onDragStart={(e) => e.dataTransfer.setData('application/novera-block', meta.type)}
                                    onClick={() => onAddBlock(meta)}
                                    className="flex w-full cursor-pointer items-center justify-between rounded border border-[#D5DCE6] px-2.5 py-2 text-start text-sm hover:border-[#6658E8] hover:bg-[#6658E8]/5"
                                >
                                    <span>{meta.label}</span>
                                    <Plus className="h-4 w-4 text-stone-500" aria-hidden="true" />
                                </button>
                            ))}
                        </div>

                        <div className="space-y-1.5 border-t border-[#D5DCE6] pt-3">
                            <div className="flex items-center justify-between text-[11px] font-semibold text-[#6658E8]">
                                <span>بلوک‌های پرو (Pro)</span>
                                {!hasPro && <span className="text-amber-700">نیاز به لایسنس</span>}
                            </div>
                            {hasPro
                                ? proBlocks.map((meta) => (
                                      <button
                                          key={meta.type}
                                          type="button"
                                          draggable
                                          onDragStart={(e) =>
                                              e.dataTransfer.setData('application/novera-block', meta.type)
                                          }
                                          onClick={() => onAddBlock(meta)}
                                          className="flex w-full cursor-pointer items-center justify-between rounded border border-[#6658E8]/30 bg-[#6658E8]/5 px-2.5 py-2 text-start text-sm hover:border-[#6658E8]"
                                      >
                                          <span>{meta.label}</span>
                                          <Plus className="h-4 w-4 text-[#6658E8]" aria-hidden="true" />
                                      </button>
                                  ))
                                : PRO_SHOWCASE_BLOCKS.map((item) => (
                                      <div
                                          key={item.type}
                                          title="این بلوک در نسخه صفحه‌ساز پرو فعال می‌شود"
                                          className="flex w-full items-center justify-between rounded border border-dashed border-stone-300 bg-stone-50 px-2.5 py-2 text-start text-xs text-stone-500"
                                      >
                                          <span>{item.label}</span>
                                          <span className="inline-flex items-center gap-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-800">
                                              <Lock className="h-3 w-3" aria-hidden="true" />
                                              پرو
                                          </span>
                                      </div>
                                  ))}
                        </div>
                    </div>
                </>
            ) : (
                <div className="flex-1 overflow-y-auto">
                    <LayersTree
                        nodes={sections ?? []}
                        selectedId={selectedNodeId}
                        onSelect={onSelectNode}
                        onReorder={onReorderNodes}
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
