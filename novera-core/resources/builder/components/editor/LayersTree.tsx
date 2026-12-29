import { useState } from 'react';
import { EyeOff, Lock, MoreVertical } from 'lucide-react';
import type { BuilderNode } from '../../types';
import { BLOCK_TYPE_LABELS, PRO_SHOWCASE_BLOCKS } from './constants';
import { Tooltip } from './Tooltip';
import { LayerContextMenu } from './layers/LayerContextMenu';
import { buildLayerContextActions, type LayerContextActionId } from './layers/contextMenuUtils';

interface LayersTreeProps {
    nodes: BuilderNode[];
    selectedId: string | null;
    showNodeIds?: boolean;
    hasNodeClipboard?: boolean;
    hasStyleClipboard?: boolean;
    onSelect: (id: string) => void;
    onReorder: (dragId: string, targetId: string) => void;
    onContextAction?: (node: BuilderNode, actionId: LayerContextActionId) => void;
    onRenameNode?: (nodeId: string, label: string) => void;
    depth?: number;
}

export function LayersTree({
    nodes,
    selectedId,
    showNodeIds = true,
    hasNodeClipboard = false,
    hasStyleClipboard = false,
    onSelect,
    onReorder,
    onContextAction,
    onRenameNode,
    depth = 0,
}: LayersTreeProps) {
    const [menuState, setMenuState] = useState<{ node: BuilderNode; x: number; y: number } | null>(null);
    const [editingId, setEditingId] = useState<string | null>(null);
    const [draftLabel, setDraftLabel] = useState('');

    const nodeLabel = (node: BuilderNode): string =>
        node.label ||
        BLOCK_TYPE_LABELS[node.type] ||
        PRO_SHOWCASE_BLOCKS.find((p) => p.type === node.type)?.label ||
        node.type;

    const handleAction = (node: BuilderNode, actionId: LayerContextActionId) => {
        if (actionId === 'rename') {
            setEditingId(node.id);
            setDraftLabel(nodeLabel(node));
            return;
        }
        onContextAction?.(node, actionId);
    };

    return (
        <div className="space-y-0.5">
            {(nodes ?? []).map((node) => (
                <div key={node.id}>
                    <div
                        draggable={editingId !== node.id}
                        onDragStart={(e) => e.dataTransfer.setData('application/novera-layer', node.id)}
                        onDragOver={(e) => e.preventDefault()}
                        onDrop={(e) => {
                            e.preventDefault();
                            const dragId = e.dataTransfer.getData('application/novera-layer');
                            if (dragId && dragId !== node.id) {
                                onReorder(dragId, node.id);
                            }
                        }}
                        onContextMenu={(e) => {
                            e.preventDefault();
                            onSelect(node.id);
                            setMenuState({ node, x: e.clientX, y: e.clientY });
                        }}
                        style={{ paddingInlineStart: `${depth * 12 + 8}px` }}
                        className={`group flex w-full items-center justify-between gap-1 rounded px-2 py-1 text-start text-xs ${
                            node.id === selectedId
                                ? 'bg-[#6658E8]/15 font-semibold text-[#6658E8]'
                                : 'text-stone-700 hover:bg-stone-100'
                        }`}
                    >
                        {editingId === node.id ? (
                            <input
                                type="text"
                                autoFocus
                                value={draftLabel}
                                onChange={(e) => setDraftLabel(e.target.value)}
                                onBlur={() => {
                                    onRenameNode?.(node.id, draftLabel.trim());
                                    setEditingId(null);
                                }}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') {
                                        onRenameNode?.(node.id, draftLabel.trim());
                                        setEditingId(null);
                                    } else if (e.key === 'Escape') {
                                        setEditingId(null);
                                    }
                                }}
                                className="min-w-0 flex-1 rounded border border-[#6658E8] bg-white px-1.5 py-0.5 text-xs text-[#111521] focus:outline-none"
                            />
                        ) : (
                            <button
                                type="button"
                                onClick={() => onSelect(node.id)}
                                className={`flex min-w-0 flex-1 cursor-pointer items-center gap-1 truncate text-start focus:outline-none ${
                                    node.hidden ? 'opacity-50 line-through' : ''
                                }`}
                            >
                                <span className="truncate">{nodeLabel(node)}</span>
                                {node.locked && (
                                    <Tooltip label="این لایه قفل شده است">
                                        <Lock className="h-3 w-3 shrink-0 text-[#6658E8]" aria-hidden="true" />
                                    </Tooltip>
                                )}
                                {node.hidden && (
                                    <Tooltip label="این لایه مخفی است">
                                        <EyeOff className="h-3 w-3 shrink-0 text-amber-600" aria-hidden="true" />
                                    </Tooltip>
                                )}
                            </button>
                        )}

                        <div className="flex shrink-0 items-center gap-0.5">
                            {showNodeIds && (
                                <Tooltip label="شناسه یکتای لایه">
                                    <span className="font-mono text-[10px] text-stone-400">#{node.id.slice(-4)}</span>
                                </Tooltip>
                            )}
                            {onContextAction && (
                                <Tooltip label="منوی عملیات و تنظیمات لایه">
                                    <button
                                        type="button"
                                        aria-label={`تنظیمات لایه ${nodeLabel(node)}`}
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            const rect = e.currentTarget.getBoundingClientRect();
                                            onSelect(node.id);
                                            setMenuState({ node, x: rect.left, y: rect.bottom + 4 });
                                        }}
                                        className="cursor-pointer rounded p-0.5 text-stone-400 opacity-0 hover:bg-stone-200 hover:text-[#111521] group-hover:opacity-100 focus:opacity-100"
                                    >
                                        <MoreVertical className="h-3.5 w-3.5" aria-hidden="true" />
                                    </button>
                                </Tooltip>
                            )}
                        </div>
                    </div>
                    {Array.isArray(node.children) && node.children.length > 0 && (
                        <LayersTree
                            nodes={node.children}
                            selectedId={selectedId}
                            showNodeIds={showNodeIds}
                            hasNodeClipboard={hasNodeClipboard}
                            hasStyleClipboard={hasStyleClipboard}
                            onSelect={onSelect}
                            onReorder={onReorder}
                            onContextAction={onContextAction}
                            onRenameNode={onRenameNode}
                            depth={depth + 1}
                        />
                    )}
                </div>
            ))}

            {menuState && (
                <LayerContextMenu
                    x={menuState.x}
                    y={menuState.y}
                    title={nodeLabel(menuState.node)}
                    actions={buildLayerContextActions({
                        nodeId: menuState.node.id,
                        isLocked: Boolean(menuState.node.locked),
                        isHidden: Boolean(menuState.node.hidden),
                        hasNodeClipboard,
                        hasStyleClipboard,
                        isContainer: menuState.node.type === 'section' || menuState.node.type === 'container',
                    })}
                    onAction={(actionId) => handleAction(menuState.node, actionId)}
                    onClose={() => setMenuState(null)}
                />
            )}
        </div>
    );
}
