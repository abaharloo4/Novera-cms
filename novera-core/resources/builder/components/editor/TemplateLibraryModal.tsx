import { useEffect, useState } from 'react';
import { Download, Plus, Trash2, Upload, X } from 'lucide-react';
import type { BuilderDocument } from '../../types';

interface TemplateItem {
    id: number;
    title: string;
    type: string;
    locale: string;
    payload: BuilderDocument;
}

interface TemplateLibraryModalProps {
    open: boolean;
    apiUrl?: string;
    csrfToken?: string;
    currentDocument: BuilderDocument;
    onInsertTemplate: (doc: BuilderDocument) => void;
    onClose: () => void;
}

export function TemplateLibraryModal({
    open,
    apiUrl = '/admin/builder/templates',
    csrfToken = '',
    currentDocument,
    onInsertTemplate,
    onClose,
}: TemplateLibraryModalProps) {
    const [items, setItems] = useState<TemplateItem[]>([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [newTitle, setNewTitle] = useState('');
    const [newType, setNewType] = useState<'page' | 'section' | 'container'>('section');
    const [importJson, setImportJson] = useState('');

    const loadTemplates = async () => {
        setLoading(true);
        setError(null);
        try {
            const res = await fetch(apiUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('دریافت لیست قالب‌ها ناموفق بود.');
            const data = (await res.json()) as { items?: TemplateItem[] };
            setItems(Array.isArray(data.items) ? data.items : []);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'خطای نامشخص');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        if (open) {
            void loadTemplates();
        }
    }, [open]);

    if (!open) return null;

    const handleSaveCurrent = async () => {
        if (!newTitle.trim()) return;
        setError(null);
        try {
            const res = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    title: newTitle.trim(),
                    type: newType,
                    locale: 'fa',
                    payload: currentDocument,
                }),
            });
            if (!res.ok) throw new Error('ذخیره قالب ناموفق بود.');
            setNewTitle('');
            await loadTemplates();
        } catch (err) {
            setError(err instanceof Error ? err.message : 'خطا در ذخیره');
        }
    };

    const handleImport = async () => {
        if (!importJson.trim()) return;
        setError(null);
        try {
            const res = await fetch(`${apiUrl}/import`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ json: importJson }),
            });
            if (!res.ok) throw new Error('فایل JSON قالب نامعتبر است.');
            setImportJson('');
            await loadTemplates();
        } catch (err) {
            setError(err instanceof Error ? err.message : 'خطا در درون‌ریزی');
        }
    };

    const handleDelete = async (id: number) => {
        setError(null);
        const res = await fetch(`${apiUrl}/${id}`, {
            method: 'DELETE',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        if (res.ok) {
            setItems((prev) => prev.filter((item) => item.id !== id));
        }
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="کتابخانه قالب‌های صفحه‌ساز"
            onClick={onClose}
            onKeyDown={(e) => {
                if (e.key === 'Escape') onClose();
            }}
        >
            <div
                className="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-lg border border-stone-300 bg-white shadow-2xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-stone-200 bg-[#111521] px-4 py-3 text-white">
                    <h3 className="text-sm font-bold">کتابخانه قالب‌ها (ذخیره، درج، Import/Export)</h3>
                    <button type="button" aria-label="بستن" onClick={onClose} className="cursor-pointer rounded p-1 hover:bg-[#252C3A]">
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div className="space-y-4 overflow-y-auto p-4 text-xs">
                    {error && <div className="rounded border border-red-300 bg-red-50 px-3 py-2 text-red-700">{error}</div>}

                    <div className="flex flex-wrap items-center gap-2 rounded border border-stone-200 bg-stone-50 p-3">
                        <input
                            type="text"
                            value={newTitle}
                            onChange={(e) => setNewTitle(e.target.value)}
                            placeholder="نام قالب جدید..."
                            className="min-w-[160px] flex-1 rounded border border-stone-300 bg-white px-2.5 py-1.5"
                        />
                        <select
                            value={newType}
                            onChange={(e) => setNewType(e.target.value as 'page' | 'section' | 'container')}
                            className="rounded border border-stone-300 bg-white px-2 py-1.5"
                        >
                            <option value="section">بخش</option>
                            <option value="page">صفحه</option>
                            <option value="container">کانتینر</option>
                        </select>
                        <button
                            type="button"
                            onClick={() => void handleSaveCurrent()}
                            className="inline-flex cursor-pointer items-center gap-1 rounded bg-[#6658E8] px-3 py-1.5 font-medium text-white hover:bg-[#5345D6]"
                        >
                            <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                            ذخیره سند فعلی
                        </button>
                    </div>

                    <div className="space-y-2">
                        <h4 className="font-bold text-[#111521]">قالب‌های ذخیره‌شده</h4>
                        {loading ? (
                            <p className="py-4 text-center text-stone-500">در حال بارگذاری...</p>
                        ) : items.length === 0 ? (
                            <p className="rounded border border-dashed border-stone-300 py-6 text-center text-stone-400">
                                هنوز قالبی ذخیره نشده است.
                            </p>
                        ) : (
                            <div className="space-y-1.5">
                                {items.map((tpl) => (
                                    <div key={tpl.id} className="flex items-center justify-between rounded border border-stone-200 px-3 py-2">
                                        <div>
                                            <span className="font-semibold text-[#111521]">{tpl.title}</span>
                                            <span className="ms-2 rounded bg-stone-100 px-1.5 py-0.5 text-[10px] text-stone-600">{tpl.type}</span>
                                        </div>
                                        <div className="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    onInsertTemplate(tpl.payload);
                                                    onClose();
                                                }}
                                                className="cursor-pointer rounded bg-[#6658E8]/10 px-2.5 py-1 font-medium text-[#6658E8] hover:bg-[#6658E8]/20"
                                            >
                                                درج در صفحه
                                            </button>
                                            <a
                                                href={`${apiUrl}/${tpl.id}/export`}
                                                className="inline-flex items-center gap-1 rounded border border-stone-300 px-2 py-1 hover:bg-stone-100"
                                            >
                                                <Download className="h-3 w-3" aria-hidden="true" />
                                                JSON
                                            </a>
                                            <button
                                                type="button"
                                                aria-label={`حذف قالب ${tpl.title}`}
                                                onClick={() => void handleDelete(tpl.id)}
                                                className="cursor-pointer rounded p-1 text-red-600 hover:bg-red-50"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="space-y-2 border-t border-stone-200 pt-3">
                        <h4 className="font-bold text-[#111521]">درون‌ریزی قالب (Import JSON)</h4>
                        <textarea
                            rows={3}
                            value={importJson}
                            onChange={(e) => setImportJson(e.target.value)}
                            placeholder='{"novera_template_version": 1, ...}'
                            className="w-full rounded border border-stone-300 p-2 font-mono text-[11px]"
                        />
                        <button
                            type="button"
                            onClick={() => void handleImport()}
                            className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#6658E8] px-3 py-1.5 font-medium text-[#6658E8] hover:bg-[#6658E8]/5"
                        >
                            <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                            درون‌ریزی قالب
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
