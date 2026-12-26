import type { BuilderNode } from '../../types';
import { BLOCK_TYPE_LABELS, PRO_SHOWCASE_BLOCKS } from './constants';

interface LayersTreeProps {
    nodes: BuilderNode[];
    selectedId: string | null;
    onSelect: (id: string) => void;
    onReorder: (dragId: string, targetId: string) => void;
    depth?: number;
}

export function LayersTree({ nodes, selectedId, onSelect, onReorder, depth = 0 }: LayersTreeProps) {
    return (
        <div className="space-y-0.5">
            {(nodes ?? []).map((node) => (
                <div key={node.id}>
                    <button
                        type="button"
                        draggable
                        onDragStart={(e) => e.dataTransfer.setData('application/novera-layer', node.id)}
                        onDragOver={(e) => e.preventDefault()}
                        onDrop={(e) => {
                            e.preventDefault();
                            const dragId = e.dataTransfer.getData('application/novera-layer');
                            if (dragId && dragId !== node.id) {
                                onReorder(dragId, node.id);
                            }
                        }}
                        onClick={() => onSelect(node.id)}
                        style={{ paddingInlineStart: `${depth * 12 + 8}px` }}
                        className={`flex w-full cursor-pointer items-center justify-between rounded px-2 py-1 text-start text-xs focus:outline-none focus:ring-2 focus:ring-[#6658E8] ${
                            node.id === selectedId
                                ? 'bg-[#6658E8]/15 font-semibold text-[#6658E8]'
                                : 'text-stone-700 hover:bg-stone-100'
                        }`}
                    >
                        <span className="truncate">
                            {BLOCK_TYPE_LABELS[node.type] ??
                                PRO_SHOWCASE_BLOCKS.find((p) => p.type === node.type)?.label ??
                                node.type}
                        </span>
                        <span className="font-mono text-[10px] text-stone-400">#{node.id.slice(-4)}</span>
                    </button>
                    {Array.isArray(node.children) && node.children.length > 0 && (
                        <LayersTree
                            nodes={node.children}
                            selectedId={selectedId}
                            onSelect={onSelect}
                            onReorder={onReorder}
                            depth={depth + 1}
                        />
                    )}
                </div>
            ))}
        </div>
    );
}
