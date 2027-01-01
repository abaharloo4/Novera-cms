import { useState, type ChangeEvent } from 'react';
import { AlertTriangle, CheckCircle2, FileUp, Loader2, X } from 'lucide-react';
import type { DirectionMode } from '../../types';

export interface ElementorImportReport {
    converted?: number;
    unsupported?: number;
    warnings?: string[];
    [key: string]: unknown;
}

interface ElementorImportModalProps {
    open: boolean;
    previewUrl?: string;
    importUrl?: string;
    csrfToken?: string;
    onClose: () => void;
    onImported?: (documentId: number) => void;
}

export function ElementorImportModal({
    open,
    previewUrl = '/admin/builder/import/elementor/preview',
    importUrl = '/admin/builder/import/elementor',
    csrfToken,
    onClose,
    onImported,
}: ElementorImportModalProps) {
    const [title, setTitle] = useState('');
    const [jsonText, setJsonText] = useState('');
    const [fileName, setFileName] = useState<string | null>(null);
    const [sourceDir, setSourceDir] = useState<DirectionMode>('rtl');
    const [report, setReport] = useState<ElementorImportReport | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState<'preview' | 'import' | null>(null);

    if (!open) {
        return null;
    }

    const handleFileChange = async (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;

        setError(null);
        setReport(null);
        setFileName(file.name);

        try {
            const text = await file.text();
            setJsonText(text);
            if (title.trim() === '') {
                try {
                    const parsed = JSON.parse(text) as { title?: unknown };
                    if (typeof parsed.title === 'string' && parsed.title.trim() !== '') {
                        setTitle(parsed.title.trim());
                    } else {
                        setTitle(file.name.replace(/\.json$/i, ''));
                    }
                } catch {
                    setTitle(file.name.replace(/\.json$/i, ''));
                }
            }
        } catch {
            setError('خواندن فایل انتخاب‌شده انجام نشد.');
        }
    };

    const handlePreview = async () => {
        if (jsonText.trim() === '') {
            setError('ابتدا یک فایل JSON المنتور انتخاب کنید.');
            return;
        }

        setLoading('preview');
        setError(null);
        try {
            const res = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken ?? '',
                },
                body: JSON.stringify({ json: jsonText, source_dir: sourceDir }),
            });
            const data = (await res.json()) as { message?: string; report?: ElementorImportReport };
            if (!res.ok) {
                setError(data.message ?? `خطا در پیش‌نمایش (HTTP ${res.status})`);
                setReport(null);
                return;
            }
            setReport(data.report ?? {});
        } catch {
            setError('ارتباط با سرور برای پیش‌نمایش برقرار نشد.');
        } finally {
            setLoading(null);
        }
    };

    const handleImport = async () => {
        if (jsonText.trim() === '' || title.trim() === '') {
            setError('عنوان سند و فایل JSON الزامی هستند.');
            return;
        }

        setLoading('import');
        setError(null);
        try {
            const res = await fetch(importUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken ?? '',
                },
                body: JSON.stringify({
                    title: title.trim(),
                    json: jsonText,
                    source_dir: sourceDir,
                    locale: sourceDir === 'ltr' ? 'en' : 'fa',
                }),
            });
            const data = (await res.json()) as { message?: string; document_id?: number };
            if (!res.ok || typeof data.document_id !== 'number') {
                setError(data.message ?? `خطا در وارد کردن سند (HTTP ${res.status})`);
                return;
            }

            if (onImported) {
                onImported(data.document_id);
            } else {
                window.location.href = `/admin/builder/${data.document_id}`;
            }
        } catch {
            setError('ارتباط با سرور برای وارد کردن سند برقرار نشد.');
        } finally {
            setLoading(null);
        }
    };

    const resetAndClose = () => {
        setError(null);
        setReport(null);
        onClose();
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="elementor-import-title"
        >
            <div className="w-full max-w-lg rounded-lg border border-[#343E52] bg-[#1A2030] p-5 text-[#F4F6FA] shadow-xl">
                <div className="mb-4 flex items-center justify-between">
                    <h2 id="elementor-import-title" className="flex items-center gap-2 text-base font-semibold">
                        <FileUp className="h-4 w-4 text-[#C7F36B]" aria-hidden="true" />
                        وارد کردن از Elementor
                    </h2>
                    <button
                        type="button"
                        onClick={resetAndClose}
                        aria-label="بستن"
                        className="cursor-pointer rounded p-1 text-[#D5DCE6] hover:bg-[#252C3A]"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div className="space-y-4 text-sm">
                    <div>
                        <label htmlFor="elementor-file-input" className="mb-1.5 block text-xs text-[#D5DCE6]">
                            فایل JSON خروجی Elementor
                        </label>
                        <input
                            id="elementor-file-input"
                            type="file"
                            accept=".json,application/json"
                            onChange={handleFileChange}
                            className="block w-full cursor-pointer rounded border border-[#343E52] bg-[#111521] px-3 py-2 text-xs text-[#F4F6FA] file:me-3 file:cursor-pointer file:rounded file:border-0 file:bg-[#6658E8] file:px-3 file:py-1 file:text-xs file:font-medium file:text-white"
                        />
                        {fileName && <p className="mt-1 text-xs text-[#78C9D4]">فایل انتخاب‌شده: {fileName}</p>}
                    </div>

                    <div>
                        <label htmlFor="elementor-doc-title" className="mb-1.5 block text-xs text-[#D5DCE6]">
                            عنوان سند جدید
                        </label>
                        <input
                            id="elementor-doc-title"
                            type="text"
                            value={title}
                            onChange={(e) => setTitle(e.target.value)}
                            placeholder="مثلاً: صفحه‌ی فرود کمپین"
                            className="w-full rounded border border-[#343E52] bg-[#111521] px-3 py-2 text-xs text-[#F4F6FA] focus:border-[#6658E8] focus:outline-none"
                        />
                    </div>

                    <div>
                        <span className="mb-1.5 block text-xs text-[#D5DCE6]">جهت فایل مبدا</span>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                onClick={() => {
                                    setSourceDir('rtl');
                                    setReport(null);
                                }}
                                aria-pressed={sourceDir === 'rtl'}
                                className={`flex-1 cursor-pointer rounded border px-3 py-2 text-xs font-medium ${
                                    sourceDir === 'rtl'
                                        ? 'border-[#6658E8] bg-[#6658E8]/20 text-white'
                                        : 'border-[#343E52] bg-[#111521] text-[#D5DCE6]'
                                }`}
                            >
                                راست‌به‌چپ (RTL)
                            </button>
                            <button
                                type="button"
                                onClick={() => {
                                    setSourceDir('ltr');
                                    setReport(null);
                                }}
                                aria-pressed={sourceDir === 'ltr'}
                                className={`flex-1 cursor-pointer rounded border px-3 py-2 text-xs font-medium ${
                                    sourceDir === 'ltr'
                                        ? 'border-[#6658E8] bg-[#6658E8]/20 text-white'
                                        : 'border-[#343E52] bg-[#111521] text-[#D5DCE6]'
                                }`}
                            >
                                چپ‌به‌راست (LTR)
                            </button>
                        </div>
                    </div>

                    {error && (
                        <div className="flex items-start gap-2 rounded border border-red-500/40 bg-red-500/10 p-3 text-xs text-red-200" role="alert">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>{error}</span>
                        </div>
                    )}

                    {report && (
                        <div className="rounded border border-[#343E52] bg-[#111521] p-3 text-xs">
                            <div className="mb-2 flex items-center gap-1.5 font-semibold text-[#C7F36B]">
                                <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                پیش‌نمایش گزارش تبدیل
                            </div>
                            <div className="flex flex-wrap gap-4 text-[#D5DCE6]">
                                <span>تبدیل‌شده: {String(report.converted ?? 0)}</span>
                                <span>پشتیبانی‌نشده: {String(report.unsupported ?? 0)}</span>
                            </div>
                            {Array.isArray(report.warnings) && report.warnings.length > 0 && (
                                <ul className="mt-2 list-inside list-disc space-y-1 text-amber-300">
                                    {report.warnings.map((w, idx) => (
                                        <li key={idx}>{w}</li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    )}
                </div>

                <div className="mt-5 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        onClick={resetAndClose}
                        className="cursor-pointer rounded border border-[#343E52] bg-[#252C3A] px-3 py-1.5 text-xs text-[#D5DCE6] hover:border-[#6658E8]"
                    >
                        انصراف
                    </button>
                    <button
                        type="button"
                        onClick={handlePreview}
                        disabled={loading !== null || jsonText.trim() === ''}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded border border-[#343E52] bg-[#252C3A] px-3 py-1.5 text-xs font-medium text-[#F4F6FA] hover:border-[#6658E8] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {loading === 'preview' && <Loader2 className="h-3.5 w-3.5 animate-spin" aria-hidden="true" />}
                        پیش‌نمایش گزارش
                    </button>
                    <button
                        type="button"
                        onClick={handleImport}
                        disabled={loading !== null || report === null || title.trim() === ''}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded bg-[#6658E8] px-3.5 py-1.5 text-xs font-medium text-white hover:bg-[#5345D6] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {loading === 'import' && <Loader2 className="h-3.5 w-3.5 animate-spin" aria-hidden="true" />}
                        تأیید و رفتن به سند
                    </button>
                </div>
            </div>
        </div>
    );
}
