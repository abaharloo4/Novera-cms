import { useEffect, useState } from 'react';
import { History, RotateCcw, X } from 'lucide-react';
import type { BuilderDocument } from '../../types';

interface RevisionItem {
    id: number;
    version: number;
    label: string | null;
    is_autosave: boolean;
    created_at: string;
}

interface HistoryDrawerProps {
    open: boolean;
    revisionsUrl?: string;
    csrfToken?: string;
    onRestore: (doc: BuilderDocument, version: number) => void;
    onClose: () => void;
}

export function HistoryDrawer({ open, revisionsUrl, csrfToken, onRestore, onClose }: HistoryDrawerProps) {
    const [items, setItems] = useState<RevisionItem[]>([]);
    const [activeId, setActiveId] = useState<number | null>(null);
    const [publishedId, setPublishedId] = useState<number | null>(null);
    const [loading, setLoading] = useState(false);
    const [restoringId, setRestoringId] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!open || !revisionsUrl) return;
        let cancelled = false;
        setLoading(true);
        setError(null);

        fetch(revisionsUrl, { headers: { Accept: 'application/json' } })
            .then(async (res) => {
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                return (await res.json()) as {
                    items?: RevisionItem[];
                    active_revision_id?: number | null;
                    published_revision_id?: number | null;
                };
            })
            .then((data) => {
                if (cancelled) return;
                setItems(Array.isArray(data.items) ? data.items : []);
                setActiveId(data.active_revision_id ?? null);
                setPublishedId(data.published_revision_id ?? null);
            })
            .catch((err) => {
                if (!cancelled) setError(err instanceof Error ? err.message : 'خطا در دریافت تاریخچه');
            })
            .finally(() => {
                if (!cancelled) setLoading(false);
            });

        return () => {
            cancelled = true;
        };
    }, [open, revisionsUrl]);

    if (!open) return null;

    const handleRestore = async (rev: RevisionItem) => {
        if (!revisionsUrl) return;
        setRestoringId(rev.id);
        setError(null);
        try {
            const res = await fetch(`${revisionsUrl}/${rev.id}/restore`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken ?? '',
                },
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = (await res.json()) as { document?: BuilderDocument; version?: number };
            if (data.document) {
                onRestore(data.document, data.version ?? rev.version);
                onClose();
            }
        } catch (err) {
            setError(err instanceof Error ? err.message : 'بازگردانی انجام نشد');
        } finally {
            setRestoringId(null);
        }
    };

    return (
        <div
            className="fixed inset-0 z-50 flex justify-end bg-black/40"
            role="dialog"
            aria-modal="true"
            aria-label="تاریخچه نسخه‌ها"
            onClick={onClose}
        >
            <aside
                className="flex h-full w-80 max-w-full flex-col border-s border-stone-300 bg-white shadow-2xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-stone-200 px-4 py-3">
                    <h2 className="flex items-center gap-1.5 text-sm font-bold text-[#111521]">
                        <History className="h-4 w-4 text-[#6658E8]" aria-hidden="true" />
                        تاریخچه نسخه‌ها
                    </h2>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="بستن تاریخچه"
                        className="cursor-pointer rounded p-1 text-stone-500 hover:bg-stone-100"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div className="min-h-0 flex-1 overflow-y-auto p-3">
                    {!revisionsUrl ? (
                        <p className="text-xs text-stone-500">آدرس تاریخچه برای این سند تنظیم نشده است.</p>
                    ) : loading ? (
                        <p className="text-xs text-stone-500">در حال دریافت نسخه‌ها...</p>
                    ) : error ? (
                        <p className="rounded border border-red-200 bg-red-50 p-2 text-xs text-red-700">{error}</p>
                    ) : items.length === 0 ? (
                        <p className="text-xs text-stone-500">هنوز نسخه‌ای ذخیره نشده است.</p>
                    ) : (
                        <ul className="space-y-2">
                            {items.map((rev) => {
                                const isActive = rev.id === activeId;
                                const isPublished = rev.id === publishedId;
                                return (
                                    <li
                                        key={rev.id}
                                        className={`rounded-md border p-2.5 text-xs ${
                                            isActive ? 'border-[#6658E8] bg-[#6658E8]/5' : 'border-stone-200 bg-white'
                                        }`}
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-semibold text-[#111521]">
                                                نسخه {rev.version}
                                            </span>
                                            <div className="flex gap-1 text-[10px]">
                                                {rev.is_autosave && (
                                                    <span className="rounded bg-stone-100 px-1.5 py-0.5 text-stone-600">
                                                        خودکار
                                                    </span>
                                                )}
                                                {isPublished && (
                                                    <span className="rounded bg-[#C7F36B] px-1.5 py-0.5 font-semibold text-[#111521]">
                                                        منتشرشده
                                                    </span>
                                                )}
                                                {isActive && (
                                                    <span className="rounded bg-[#6658E8] px-1.5 py-0.5 text-white">
                                                        فعال
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                        {rev.label && <p className="mt-1 text-stone-600">{rev.label}</p>}
                                        <div className="mt-2 flex items-center justify-between text-[11px] text-stone-500">
                                            <span>{new Date(rev.created_at).toLocaleString('fa-IR')}</span>
                                            {!isActive && (
                                                <button
                                                    type="button"
                                                    disabled={restoringId === rev.id}
                                                    onClick={() => void handleRestore(rev)}
                                                    className="inline-flex cursor-pointer items-center gap-1 rounded border border-stone-300 bg-white px-2 py-0.5 text-[11px] text-[#111521] hover:border-[#6658E8] disabled:opacity-50"
                                                >
                                                    <RotateCcw className="h-3 w-3" aria-hidden="true" />
                                                    بازگردانی
                                                </button>
                                            )}
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>
            </aside>
        </div>
    );
}
