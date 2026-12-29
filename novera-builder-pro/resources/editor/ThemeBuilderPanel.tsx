import React, { useState } from 'react';

interface ProSdk {
    useStore: {
        getState: () => {
            document: { meta?: Record<string, unknown> };
            updateDocumentMeta: (key: string, value: unknown) => void;
        };
    };
}

interface ThemeBuilderMeta {
    location?: string;
    target_post_type?: string;
    priority?: number;
    include?: string[];
    exclude?: string[];
}

export function ThemeBuilderPanel({ sdk }: { sdk: ProSdk }) {
    const [open, setOpen] = useState(false);
    const meta = sdk.useStore.getState().document.meta ?? {};
    const tb = (meta.theme_builder as ThemeBuilderMeta | undefined) ?? {};

    const update = (patch: Partial<ThemeBuilderMeta>) => {
        sdk.useStore.getState().updateDocumentMeta('theme_builder', { ...tb, ...patch });
    };

    const parseLines = (raw: string): string[] =>
        raw
            .split('\n')
            .map((line) => line.trim())
            .filter(Boolean);

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="cursor-pointer rounded border border-[#C7F36B]/50 bg-[#C7F36B]/15 px-2.5 py-1 text-xs font-medium text-[#C7F36B] hover:bg-[#C7F36B]/25"
            >
                قالب‌ساز Pro
            </button>
            {open && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
                    role="dialog"
                    aria-modal="true"
                    aria-label="تنظیمات قالب‌ساز نوورا پرو"
                    onClick={() => setOpen(false)}
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') setOpen(false);
                    }}
                >
                    <div
                        className="w-full max-w-md space-y-4 rounded-lg border border-stone-300 bg-white p-5 text-xs text-[#111521] shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-center justify-between border-b border-stone-200 pb-2.5">
                            <h3 className="text-sm font-bold">تنظیمات قالب‌ساز (Theme Builder)</h3>
                            <button
                                type="button"
                                aria-label="بستن"
                                onClick={() => setOpen(false)}
                                className="cursor-pointer rounded px-2 py-1 hover:bg-stone-100"
                            >
                                ✕
                            </button>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <label className="block">
                                <span className="mb-1 block font-medium text-stone-600">جایگاه قالب</span>
                                <select
                                    value={tb.location ?? 'none'}
                                    onChange={(e) => update({ location: e.target.value })}
                                    className="w-full rounded border border-stone-300 bg-white px-2.5 py-1.5"
                                >
                                    <option value="none">برگه عادی</option>
                                    <option value="header">هدر سراسری</option>
                                    <option value="footer">فوتر سراسری</option>
                                    <option value="single">نمای تکی نوشته</option>
                                    <option value="archive">آرشیو دسته‌بندی</option>
                                    <option value="search">نتایج جستجو</option>
                                    <option value="error_404">صفحه ۴۰۴</option>
                                    <option value="popup">پاپ‌آپ</option>
                                </select>
                            </label>
                            <label className="block">
                                <span className="mb-1 block font-medium text-stone-600">اولویت (Priority)</span>
                                <input
                                    type="number"
                                    value={tb.priority ?? 10}
                                    onChange={(e) => update({ priority: Number(e.target.value) || 0 })}
                                    className="w-full rounded border border-stone-300 px-2.5 py-1.5"
                                />
                            </label>
                        </div>

                        <label className="block">
                            <span className="mb-1 block font-medium text-stone-600">
                                شرایط نمایش (Include) — هر خط یک شرط
                            </span>
                            <textarea
                                rows={3}
                                placeholder={'entire_site\npost_type:post\nsingular:special-page'}
                                value={(tb.include ?? []).join('\n')}
                                onChange={(e) => update({ include: parseLines(e.target.value) })}
                                className="w-full rounded border border-stone-300 px-2.5 py-1.5 font-mono text-[11px]"
                            />
                        </label>

                        <label className="block">
                            <span className="mb-1 block font-medium text-stone-600">
                                استثناها (Exclude) — هر خط یک شرط
                            </span>
                            <textarea
                                rows={2}
                                placeholder={'singular:checkout\nsingular:landing-clean'}
                                value={(tb.exclude ?? []).join('\n')}
                                onChange={(e) => update({ exclude: parseLines(e.target.value) })}
                                className="w-full rounded border border-stone-300 px-2.5 py-1.5 font-mono text-[11px]"
                            />
                        </label>

                        <div className="flex justify-end border-t border-stone-200 pt-3">
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                className="cursor-pointer rounded bg-[#6658E8] px-4 py-1.5 font-medium text-white hover:bg-[#5345D6]"
                            >
                                ذخیره تنظیمات
                            </button>
                        </div>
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
            aria-pressed={enabled}
            className={`cursor-pointer rounded border px-2.5 py-1 text-xs font-medium ${
                enabled
                    ? 'border-amber-400 bg-amber-400/20 text-amber-200'
                    : 'border-[#343E52] bg-[#252C3A] text-[#D5DCE6] hover:border-[#6658E8]'
            }`}
        >
            {enabled ? 'حالت امن مشتری: فعال' : 'حالت امن مشتری'}
        </button>
    );
}
