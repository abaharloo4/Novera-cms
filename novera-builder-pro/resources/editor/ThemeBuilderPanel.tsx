import React, { useState } from 'react';

interface ProSdk {
    useStore: {
        getState: () => {
            document: { meta?: Record<string, unknown> };
            updateDocumentMeta: (key: string, value: unknown) => void;
        };
    };
}

export function ThemeBuilderPanel({ sdk }: { sdk: ProSdk }) {
    const [open, setOpen] = useState(false);
    const meta = sdk.useStore.getState().document.meta ?? {};
    const tb = (meta.theme_builder as Record<string, string> | undefined) ?? {};

    const update = (key: string, val: string) => {
        sdk.useStore.getState().updateDocumentMeta('theme_builder', { ...tb, [key]: val });
    };

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="rounded border border-teal-300 bg-teal-50 px-2.5 py-1 text-xs font-medium text-teal-800 hover:bg-teal-100"
            >
                قالب‌ساز Pro
            </button>
            {open && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                    <div className="w-full max-w-md rounded-xl bg-white p-5 shadow-xl space-y-4 text-xs">
                        <div className="flex items-center justify-between border-b border-stone-200 pb-2.5">
                            <h3 className="font-bold text-sm">تنظیمات قالب‌ساز (Theme Builder)</h3>
                            <button type="button" onClick={() => setOpen(false)} className="px-2 py-1 rounded hover:bg-stone-100">
                                ✕
                            </button>
                        </div>
                        <label className="block">
                            <span className="mb-1 block text-stone-600">جایگاه قالب</span>
                            <select
                                value={tb.location ?? 'none'}
                                onChange={(e) => update('location', e.target.value)}
                                className="w-full rounded border border-stone-300 px-2.5 py-1.5"
                            >
                                <option value="none">برگه عادی</option>
                                <option value="header">هدر سراسری</option>
                                <option value="footer">فوتر سراسری</option>
                                <option value="single">نمای تکی نوشته</option>
                                <option value="archive">آرشیو دسته‌بندی</option>
                            </select>
                        </label>
                        <label className="block">
                            <span className="mb-1 block text-stone-600">نوع محتوای هدف</span>
                            <select
                                value={tb.target_post_type ?? 'all'}
                                onChange={(e) => update('target_post_type', e.target.value)}
                                className="w-full rounded border border-stone-300 px-2.5 py-1.5"
                            >
                                <option value="all">همه صفحات</option>
                                <option value="post">مقالات وبلاگ</option>
                                <option value="product">محصولات فروشگاه</option>
                            </select>
                        </label>
                    </div>
                </div>
            )}
        </>
    );
}

export function ClientSafeToggle({ sdk }: { sdk: ProSdk }) {
    const [enabled, setEnabled] = useState<boolean>(() => {
        const meta = sdk.useStore.getState().document.meta ?? {};
        return Boolean(meta.client_safe);
    });

    const toggle = () => {
        const next = !enabled;
        setEnabled(next);
        sdk.useStore.getState().updateDocumentMeta('client_safe', next);
    };

    return (
        <button
            type="button"
            onClick={toggle}
            className={`rounded border px-2.5 py-1 text-xs font-medium ${
                enabled ? 'border-amber-400 bg-amber-50 text-amber-800' : 'border-stone-200 text-stone-600 hover:bg-stone-50'
            }`}
        >
            {enabled ? 'حالت امن مشتری: فعال' : 'حالت امن مشتری'}
        </button>
    );
}
