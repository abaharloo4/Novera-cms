import { useEffect, useMemo, useRef, useState } from 'react';
import { Search, X } from 'lucide-react';
import type { BlockMetadata, BuilderNode } from '../../types';
import { BLOCK_TYPE_LABELS } from './constants';

interface FinderItem {
    id: string;
    group: string;
    label: string;
    onSelect: () => void;
}

interface FinderModalProps {
    open: boolean;
    blocks: BlockMetadata[];
    sections: BuilderNode[];
    onAddBlock: (block: BlockMetadata) => void;
    onSelectNode: (nodeId: string) => void;
    onOpenTokens: () => void;
    onSaveDraft: () => void;
    onClose: () => void;
}

function flattenNodes(nodes: BuilderNode[], acc: BuilderNode[] = []): BuilderNode[] {
    for (const node of nodes) {
        acc.push(node);
        if (Array.isArray(node.children) && node.children.length > 0) {
            flattenNodes(node.children, acc);
        }
    }
    return acc;
}

export function FinderModal({
    open,
    blocks,
    sections,
    onAddBlock,
    onSelectNode,
    onOpenTokens,
    onSaveDraft,
    onClose,
}: FinderModalProps) {
    const [query, setQuery] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const inputRef = useRef<HTMLInputElement | null>(null);

    useEffect(() => {
        if (open) {
            setQuery('');
            setActiveIndex(0);
            window.setTimeout(() => inputRef.current?.focus(), 0);
        }
    }, [open]);

    const items = useMemo<FinderItem[]>(() => {
        const list: FinderItem[] = [
            { id: 'act-save', group: 'عملیات', label: 'ذخیره پیش‌نویس (Ctrl+S)', onSelect: onSaveDraft },
            { id: 'act-tokens', group: 'عملیات', label: 'باز کردن توکن‌های طراحی سایت', onSelect: onOpenTokens },
        ];
        for (const b of blocks) {
            list.push({ id: `blk-${b.type}`, group: 'افزودن بلوک', label: b.label, onSelect: () => onAddBlock(b) });
        }
        for (const n of flattenNodes(sections)) {
            const label = n.label || BLOCK_TYPE_LABELS[n.type] || n.type;
            list.push({ id: `nod-${n.id}`, group: 'لایه‌ها', label: `${label} (#${n.id.slice(-4)})`, onSelect: () => onSelectNode(n.id) });
        }
        const trimmed = query.trim().toLowerCase();
        if (!trimmed) return list.slice(0, 20);
        return list.filter((item) => item.label.toLowerCase().includes(trimmed) || item.group.includes(trimmed)).slice(0, 20);
    }, [blocks, sections, query, onAddBlock, onSelectNode, onOpenTokens, onSaveDraft]);

    if (!open) return null;

    return (
        <div
            className="fixed inset-0 z-50 flex items-start justify-center bg-black/40 pt-20"
            role="dialog"
            aria-modal="true"
            aria-label="جستجوی سریع ویرایشگر"
            onClick={onClose}
            onKeyDown={(e) => {
                if (e.key === 'Escape') {
                    e.stopPropagation();
                    onClose();
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    setActiveIndex((i) => Math.min(items.length - 1, i + 1));
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    setActiveIndex((i) => Math.max(0, i - 1));
                } else if (e.key === 'Enter' && items[activeIndex]) {
                    e.preventDefault();
                    items[activeIndex].onSelect();
                    onClose();
                }
            }}
        >
            <div
                className="w-full max-w-lg overflow-hidden rounded-lg border border-stone-300 bg-white shadow-xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center gap-2 border-b border-stone-200 px-3 py-2.5">
                    <Search className="h-4 w-4 text-stone-400" aria-hidden="true" />
                    <input
                        ref={inputRef}
                        type="text"
                        value={query}
                        onChange={(e) => {
                            setQuery(e.target.value);
                            setActiveIndex(0);
                        }}
                        placeholder="جستجوی بلوک، لایه یا عملیات..."
                        className="flex-1 bg-transparent text-sm focus:outline-none"
                    />
                    <button
                        type="button"
                        aria-label="بستن"
                        onClick={onClose}
                        className="cursor-pointer rounded p-1 text-stone-500 hover:bg-stone-100"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
                <div className="max-h-72 overflow-y-auto p-1.5">
                    {items.length === 0 ? (
                        <p className="py-6 text-center text-xs text-stone-500">موردی یافت نشد.</p>
                    ) : (
                        items.map((item, idx) => (
                            <button
                                key={item.id}
                                type="button"
                                onMouseEnter={() => setActiveIndex(idx)}
                                onClick={() => {
                                    item.onSelect();
                                    onClose();
                                }}
                                className={`flex w-full cursor-pointer items-center justify-between rounded px-2.5 py-2 text-start text-xs ${
                                    idx === activeIndex ? 'bg-[#6658E8]/12 text-[#111521]' : 'text-stone-700 hover:bg-stone-50'
                                }`}
                            >
                                <span className="truncate font-medium">{item.label}</span>
                                <span className="shrink-0 text-[10px] text-stone-500">{item.group}</span>
                            </button>
                        ))
                    )}
                </div>
            </div>
        </div>
    );
}
