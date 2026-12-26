import { useEffect, useState } from 'react';
import { Upload, X, Search } from 'lucide-react';

export interface MediaItem {
    id: number;
    name: string;
    alt: string;
    mime: string;
    url: string;
}

interface MediaPickerModalProps {
    open: boolean;
    mediaListUrl?: string;
    mediaUploadUrl?: string;
    csrfToken?: string;
    onSelect: (item: MediaItem) => void;
    onClose: () => void;
}

export function MediaPickerModal({
    open,
    mediaListUrl = '/admin/builder/media',
    mediaUploadUrl = '/admin/builder/media',
    csrfToken = '',
    onSelect,
    onClose,
}: MediaPickerModalProps) {
    const [items, setItems] = useState<MediaItem[]>([]);
    const [query, setQuery] = useState('');
    const [loading, setLoading] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const fetchItems = async (q: string) => {
        setLoading(true);
        setError(null);
        try {
            const url = q ? `${mediaListUrl}?q=${encodeURIComponent(q)}` : mediaListUrl;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = (await res.json()) as { items?: MediaItem[] };
            setItems(Array.isArray(data.items) ? data.items : []);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'خطا در دریافت رسانه‌ها');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        if (open) {
            void fetchItems(query);
        }
    }, [open]);

    const handleUpload = async (file: File | undefined) => {
        if (!file) return;
        setUploading(true);
        setError(null);
        try {
            const form = new FormData();
            form.append('file', file);
            const res = await fetch(mediaUploadUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: form,
            });
            if (!res.ok) throw new Error(`Upload failed (${res.status})`);
            const item = (await res.json()) as MediaItem;
            setItems((prev) => [item, ...prev]);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'خطا در آپلود فایل');
        } finally {
            setUploading(false);
        }
    };

    if (!open) return null;

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            dir="rtl"
            role="dialog"
            aria-modal="true"
            aria-label="کتابخانه رسانه"
            onKeyDown={(e) => {
                if (e.key === 'Escape') onClose();
            }}
        >
            <div className="w-full max-w-3xl rounded-xl bg-white shadow-2xl border border-stone-200 flex flex-col max-h-[85vh]">
                <div className="flex items-center justify-between px-5 py-3.5 border-b border-stone-200">
                    <h2 className="font-bold text-stone-800 text-base">کتابخانه رسانه</h2>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="بستن"
                        className="cursor-pointer p-1 rounded hover:bg-stone-100"
                    >
                        <X className="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <div className="flex items-center justify-between gap-3 px-5 py-3 border-b border-stone-100 bg-stone-50">
                    <div className="flex items-center gap-2 flex-1">
                        <Search className="w-4 h-4 text-stone-400" aria-hidden="true" />
                        <input
                            type="search"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && void fetchItems(query)}
                            placeholder="جستجو در نام فایل..."
                            aria-label="جستجو در نام فایل"
                            className="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm"
                        />
                    </div>
                    <label className="inline-flex items-center gap-1.5 rounded-lg bg-[#6658E8] text-white px-3.5 py-2 text-sm font-medium cursor-pointer hover:bg-[#5345D6]">
                        <Upload className="w-4 h-4" />
                        <span>{uploading ? 'در حال آپلود...' : 'آپلود تصویر'}</span>
                        <input
                            type="file"
                            accept="image/*,.svg"
                            className="hidden"
                            disabled={uploading}
                            onChange={(e) => void handleUpload(e.target.files?.[0])}
                        />
                    </label>
                </div>

                {error && <div className="px-5 py-2 text-xs text-red-600 bg-red-50">{error}</div>}

                <div className="flex-1 overflow-y-auto p-5">
                    {loading ? (
                        <div className="text-center py-10 text-sm text-stone-500">در حال بارگذاری...</div>
                    ) : items.length === 0 ? (
                        <div className="text-center py-10 text-sm text-stone-500">فایلی یافت نشد.</div>
                    ) : (
                        <div className="grid grid-cols-3 sm:grid-cols-4 gap-3">
                            {items.map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => {
                                        onSelect(item);
                                        onClose();
                                    }}
                                    className="group rounded-lg border border-[#D5DCE6] overflow-hidden text-start hover:border-[#6658E8] transition-colors"
                                >
                                    <div className="aspect-square bg-[#F4F6FA] flex items-center justify-center overflow-hidden">
                                        {item.mime.startsWith('image/') ? (
                                            <img src={item.url} alt={item.alt || item.name} className="w-full h-full object-cover" />
                                        ) : (
                                            <span className="text-xs text-[#525D73] p-2 break-all">{item.name}</span>
                                        )}
                                    </div>
                                    <div className="p-2 text-xs truncate text-[#111521] group-hover:text-[#6658E8]">
                                        {item.name}
                                    </div>
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
