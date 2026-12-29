import { useState } from 'react';
import { Plus, Trash2, X } from 'lucide-react';
import { AccordionSection } from './controls/AccordionSection';
import { ColorTokenControl } from './controls/ColorTokenControl';

interface SiteSettingsDrawerProps {
    open: boolean;
    tokens: Record<string, string>;
    fonts: Record<string, string | number>;
    typography?: Record<string, string>;
    buttons?: Record<string, number>;
    layout: Record<string, number>;
    breakpoints?: Record<string, number>;
    pageSettings?: Record<string, unknown>;
    onUpdateTokens: (next: Record<string, string>) => void;
    onUpdateFonts: (next: Record<string, string | number>) => void;
    onUpdateTypography?: (next: Record<string, string>) => void;
    onUpdateButtons?: (next: Record<string, number>) => void;
    onUpdateLayout: (next: Record<string, number>) => void;
    onUpdateBreakpoints?: (next: Record<string, number>) => void;
    onUpdatePageSettings?: (next: Record<string, unknown>) => void;
    onClose: () => void;
}

const COLOR_FIELDS: Array<{ key: string; label: string; placeholder: string }> = [
    { key: 'primary', label: 'رنگ اصلی برند (Primary)', placeholder: '#6658E8' },
    { key: 'secondary', label: 'رنگ ثانویه (Secondary)', placeholder: '#252C3A' },
    { key: 'accent', label: 'رنگ تاکیدی (Accent)', placeholder: '#C7F36B' },
    { key: 'bg', label: 'پس‌زمینه صفحه (Background)', placeholder: '#F4F6FA' },
    { key: 'surface', label: 'سطح کارت‌ها (Surface)', placeholder: '#FFFFFF' },
    { key: 'text', label: 'رنگ متن اصلی (Text)', placeholder: '#111521' },
    { key: 'muted', label: 'رنگ متن فرعی (Muted)', placeholder: '#8792A5' },
    { key: 'border', label: 'رنگ خطوط و کادر (Border)', placeholder: '#D5DCE6' },
];

const CORE_TOKEN_KEYS = new Set(COLOR_FIELDS.map((f) => f.key));

export function SiteSettingsDrawer({
    open,
    tokens,
    fonts,
    typography = {},
    buttons = {},
    layout,
    breakpoints = {},
    pageSettings = {},
    onUpdateTokens,
    onUpdateFonts,
    onUpdateTypography,
    onUpdateButtons,
    onUpdateLayout,
    onUpdateBreakpoints,
    onUpdatePageSettings,
    onClose,
}: SiteSettingsDrawerProps) {
    const [newColorKey, setNewColorKey] = useState('');
    const [newColorVal, setNewColorVal] = useState('#6658E8');

    if (!open) return null;

    const customTokenEntries = Object.entries(tokens).filter(([k]) => !CORE_TOKEN_KEYS.has(k));

    const handleAddCustomColor = () => {
        const key = newColorKey.trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
        if (!key || CORE_TOKEN_KEYS.has(key)) return;
        onUpdateTokens({ ...tokens, [key]: newColorVal });
        setNewColorKey('');
    };

    const handleRemoveCustomColor = (key: string) => {
        const next = { ...tokens };
        delete next[key];
        onUpdateTokens(next);
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-end bg-black/40"
            role="dialog"
            aria-modal="true"
            aria-label="تنظیمات سراسری سایت، توکن‌ها و فونت‌ها"
            onClick={onClose}
            onKeyDown={(e) => {
                if (e.key === 'Escape') {
                    e.stopPropagation();
                    onClose();
                }
            }}
        >
            <div
                className="flex h-full w-96 max-w-full flex-col border-s border-stone-300 bg-white shadow-2xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-stone-200 bg-[#111521] px-4 py-3 text-white">
                    <div>
                        <h3 className="text-sm font-bold">تنظیمات سراسری سایت</h3>
                        <p className="text-[11px] text-stone-300">رنگ‌ها، فونت‌ها، دکمه‌ها، چیدمان و Breakpointها</p>
                    </div>
                    <button
                        type="button"
                        aria-label="بستن"
                        onClick={onClose}
                        className="cursor-pointer rounded p-1 text-stone-300 hover:bg-[#252C3A] hover:text-white"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div className="min-h-0 flex-1 overflow-y-auto px-4 py-2">
                    <AccordionSection title="رنگ‌های سراسری (Global Colors)" defaultOpen>
                        <div className="space-y-2.5">
                            {COLOR_FIELDS.map((field) => (
                                <ColorTokenControl
                                    key={field.key}
                                    label={field.label}
                                    value={tokens[field.key] ?? ''}
                                    placeholder={field.placeholder}
                                    siteTokens={tokens}
                                    onChange={(val) => onUpdateTokens({ ...tokens, [field.key]: val })}
                                />
                            ))}

                            {customTokenEntries.length > 0 && (
                                <div className="space-y-2 border-t border-stone-200 pt-2">
                                    <span className="block text-[11px] font-semibold text-stone-600">رنگ‌های سفارشی</span>
                                    {customTokenEntries.map(([key, val]) => (
                                        <div key={key} className="flex items-end gap-1.5">
                                            <div className="min-w-0 flex-1">
                                                <ColorTokenControl
                                                    label={key}
                                                    value={val}
                                                    placeholder="#6658E8"
                                                    siteTokens={tokens}
                                                    onChange={(nextVal) => onUpdateTokens({ ...tokens, [key]: nextVal })}
                                                />
                                            </div>
                                            <button
                                                type="button"
                                                aria-label={`حذف رنگ ${key}`}
                                                onClick={() => handleRemoveCustomColor(key)}
                                                className="mb-0.5 cursor-pointer rounded border border-stone-200 p-1.5 text-red-600 hover:bg-red-50"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            )}

                            <div className="flex items-end gap-1.5 border-t border-stone-200 pt-2 text-xs">
                                <label className="min-w-0 flex-1">
                                    <span className="mb-1 block text-[10px] text-stone-500">نام رنگ سفارشی (انگلیسی)</span>
                                    <input
                                        type="text"
                                        dir="ltr"
                                        placeholder="brand_teal"
                                        value={newColorKey}
                                        onChange={(e) => setNewColorKey(e.target.value)}
                                        className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px]"
                                    />
                                </label>
                                <input
                                    type="color"
                                    aria-label="انتخاب رنگ سفارشی"
                                    value={newColorVal}
                                    onChange={(e) => setNewColorVal(e.target.value)}
                                    className="h-7 w-9 cursor-pointer rounded border border-stone-300"
                                />
                                <button
                                    type="button"
                                    onClick={handleAddCustomColor}
                                    className="inline-flex h-7 cursor-pointer items-center gap-1 rounded bg-[#6658E8] px-2 text-[11px] text-white hover:bg-[#5345D6]"
                                >
                                    <Plus className="h-3 w-3" aria-hidden="true" />
                                    افزودن
                                </button>
                            </div>
                        </div>
                    </AccordionSection>

                    <AccordionSection title="فونت‌ها و تایپوگرافی" defaultOpen>
                        <div className="space-y-2.5 text-xs">
                            <label className="block">
                                <span className="mb-1 block font-medium text-stone-600">فونت فارسی اصلی</span>
                                <select
                                    value={String(fonts.fa ?? 'Post')}
                                    onChange={(e) => onUpdateFonts({ ...fonts, fa: e.target.value })}
                                    className="w-full rounded border border-stone-300 bg-white px-2.5 py-1.5 text-xs focus:border-[#6658E8] focus:outline-none"
                                >
                                    <option value="Post">Post (فونت اصلی)</option>
                                    <option value="Estedad">Estedad</option>
                                    <option value="system-ui">System Default</option>
                                </select>
                            </label>
                            <label className="block">
                                <span className="mb-1 block font-medium text-stone-600">فونت انگلیسی / تیتر</span>
                                <select
                                    value={String(fonts.en ?? 'Space Grotesk')}
                                    onChange={(e) => onUpdateFonts({ ...fonts, en: e.target.value })}
                                    className="w-full rounded border border-stone-300 bg-white px-2.5 py-1.5 text-xs focus:border-[#6658E8] focus:outline-none"
                                >
                                    <option value="Space Grotesk">Space Grotesk</option>
                                    <option value="Inter">Inter</option>
                                    <option value="system-ui">System Default</option>
                                </select>
                            </label>
                            <label className="block">
                                <span className="mb-1 block font-medium text-stone-600">فونت فنی / کد (Mono)</span>
                                <select
                                    value={String(fonts.mono ?? 'IBM Plex Mono')}
                                    onChange={(e) => onUpdateFonts({ ...fonts, mono: e.target.value })}
                                    className="w-full rounded border border-stone-300 bg-white px-2.5 py-1.5 text-xs focus:border-[#6658E8] focus:outline-none"
                                >
                                    <option value="IBM Plex Mono">IBM Plex Mono</option>
                                    <option value="monospace">Monospace</option>
                                </select>
                            </label>
                            <div className="grid grid-cols-2 gap-2">
                                <label className="block">
                                    <span className="mb-1 block text-stone-600">اندازه پایه متن (px)</span>
                                    <input
                                        type="number"
                                        min={12}
                                        max={28}
                                        value={Number(fonts.base_size ?? 16)}
                                        onChange={(e) => onUpdateFonts({ ...fonts, base_size: Number(e.target.value) })}
                                        className="w-full rounded border border-stone-300 px-2 py-1"
                                    />
                                </label>
                                <label className="block">
                                    <span className="mb-1 block text-stone-600">ارتفاع خط فارسی</span>
                                    <input
                                        type="number"
                                        min={1.4}
                                        max={2.4}
                                        step={0.05}
                                        value={Number(fonts.line_height ?? 1.7)}
                                        onChange={(e) => onUpdateFonts({ ...fonts, line_height: Number(e.target.value) })}
                                        className="w-full rounded border border-stone-300 px-2 py-1"
                                    />
                                </label>
                            </div>
                            {onUpdateTypography && (
                                <ColorTokenControl
                                    label="رنگ پیش‌فرض لینک‌ها"
                                    value={typography.link_color ?? ''}
                                    placeholder="#6658E8"
                                    siteTokens={tokens}
                                    onChange={(val) => onUpdateTypography({ ...typography, link_color: val })}
                                />
                            )}
                        </div>
                    </AccordionSection>

                    <AccordionSection title="چیدمان و دکمه‌ها" defaultOpen>
                        <div className="grid grid-cols-2 gap-2 text-xs">
                            <label className="block">
                                <span className="mb-1 block text-stone-600">عرض کانتینر (px)</span>
                                <input
                                    type="number"
                                    min={640}
                                    max={1920}
                                    value={Number(layout.container_width ?? 1280)}
                                    onChange={(e) => onUpdateLayout({ ...layout, container_width: Number(e.target.value) })}
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-stone-600">فاصله ویجت‌ها (px)</span>
                                <input
                                    type="number"
                                    min={0}
                                    max={120}
                                    value={Number(layout.widget_gap ?? 24)}
                                    onChange={(e) => onUpdateLayout({ ...layout, widget_gap: Number(e.target.value) })}
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-stone-600">گردی پیش‌فرض دکمه</span>
                                <input
                                    type="number"
                                    min={0}
                                    max={48}
                                    value={Number(layout.btn_radius ?? buttons.radius ?? 8)}
                                    onChange={(e) => {
                                        const val = Number(e.target.value);
                                        onUpdateLayout({ ...layout, btn_radius: val });
                                        onUpdateButtons?.({ ...buttons, radius: val });
                                    }}
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            {onUpdateButtons && (
                                <>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-600">padding افقی دکمه</span>
                                        <input
                                            type="number"
                                            min={0}
                                            max={96}
                                            value={Number(buttons.pad_x ?? 20)}
                                            onChange={(e) => onUpdateButtons({ ...buttons, pad_x: Number(e.target.value) })}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-600">padding عمودی دکمه</span>
                                        <input
                                            type="number"
                                            min={0}
                                            max={64}
                                            value={Number(buttons.pad_y ?? 10)}
                                            onChange={(e) => onUpdateButtons({ ...buttons, pad_y: Number(e.target.value) })}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                </>
                            )}
                        </div>
                    </AccordionSection>

                    {onUpdateBreakpoints && (
                        <AccordionSection title="نقاط شکست (Breakpoints)" defaultOpen={false}>
                            <div className="grid grid-cols-2 gap-2 text-xs">
                                <label className="block">
                                    <span className="mb-1 block text-stone-600">تبلت (max px)</span>
                                    <input
                                        type="number"
                                        min={480}
                                        max={1440}
                                        value={Number(breakpoints.tablet ?? 1024)}
                                        onChange={(e) => onUpdateBreakpoints({ ...breakpoints, tablet: Number(e.target.value) })}
                                        className="w-full rounded border border-stone-300 px-2 py-1"
                                    />
                                </label>
                                <label className="block">
                                    <span className="mb-1 block text-stone-600">موبایل (max px)</span>
                                    <input
                                        type="number"
                                        min={320}
                                        max={1023}
                                        value={Number(breakpoints.mobile ?? 767)}
                                        onChange={(e) => onUpdateBreakpoints({ ...breakpoints, mobile: Number(e.target.value) })}
                                        className="w-full rounded border border-stone-300 px-2 py-1"
                                    />
                                </label>
                            </div>
                        </AccordionSection>
                    )}

                    {onUpdatePageSettings && (
                        <AccordionSection title="تنظیمات صفحه" defaultOpen={false}>
                            <div className="space-y-2.5 text-xs">
                                <label className="block">
                                    <span className="mb-1 block font-medium text-stone-600">قالب صفحه</span>
                                    <select
                                        value={String(pageSettings.layout ?? 'default')}
                                        onChange={(e) => onUpdatePageSettings({ ...pageSettings, layout: e.target.value })}
                                        className="w-full rounded border border-stone-300 bg-white px-2.5 py-1.5 text-xs"
                                    >
                                        <option value="default">پیش‌فرض</option>
                                        <option value="canvas">بوم کامل (Canvas)</option>
                                        <option value="full_width">تمام‌عرض (Full Width)</option>
                                    </select>
                                </label>
                                <label className="inline-flex cursor-pointer items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(pageSettings.hide_title)}
                                        onChange={(e) => onUpdatePageSettings({ ...pageSettings, hide_title: e.target.checked })}
                                        className="rounded border-stone-300 text-[#6658E8]"
                                    />
                                    <span className="text-stone-700">مخفی‌کردن عنوان صفحه</span>
                                </label>
                            </div>
                        </AccordionSection>
                    )}
                </div>
            </div>
        </div>
    );
}
