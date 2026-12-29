import { X } from 'lucide-react';
import { AccordionSection } from './controls/AccordionSection';
import { ColorTokenControl } from './controls/ColorTokenControl';

interface SiteSettingsDrawerProps {
    open: boolean;
    tokens: Record<string, string>;
    fonts: Record<string, string | number>;
    layout: Record<string, number>;
    onUpdateTokens: (next: Record<string, string>) => void;
    onUpdateFonts: (next: Record<string, string | number>) => void;
    onUpdateLayout: (next: Record<string, number>) => void;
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

export function SiteSettingsDrawer({
    open,
    tokens,
    fonts,
    layout,
    onUpdateTokens,
    onUpdateFonts,
    onUpdateLayout,
    onClose,
}: SiteSettingsDrawerProps) {
    if (!open) return null;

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
                        <p className="text-[11px] text-stone-300">رنگ‌ها، فونت‌ها، دکمه‌ها و چیدمان</p>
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
                        </div>
                    </AccordionSection>

                    <AccordionSection title="فونت‌ها و تایپوگرافی" defaultOpen>
                        <div className="space-y-2.5 text-xs">
                            <label className="block">
                                <span className="mb-1 block font-medium text-stone-600">فونت فارسی اصلی</span>
                                <select
                                    value={String(fonts.fa ?? 'Estedad')}
                                    onChange={(e) => onUpdateFonts({ ...fonts, fa: e.target.value })}
                                    className="w-full rounded border border-stone-300 bg-white px-2.5 py-1.5 text-xs focus:border-[#6658E8] focus:outline-none"
                                >
                                    <option value="Estedad">Estedad (پیش‌فرض نوورا)</option>
                                    <option value="Vazirmatn">Vazirmatn</option>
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
                                <span className="mb-1 block text-stone-600">گردی پیش‌فرض دکمه</span>
                                <input
                                    type="number"
                                    min={0}
                                    max={48}
                                    value={Number(layout.btn_radius ?? 8)}
                                    onChange={(e) => onUpdateLayout({ ...layout, btn_radius: Number(e.target.value) })}
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                        </div>
                    </AccordionSection>
                </div>
            </div>
        </div>
    );
}
