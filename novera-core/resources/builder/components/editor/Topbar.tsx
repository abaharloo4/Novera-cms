import { FileUp, History, LayoutTemplate, Monitor, Palette, Redo2, Search, Smartphone, Tablet, Undo2, UploadCloud } from 'lucide-react';
import type { EditorMode, SlotRegistration, ViewportMode } from '../../types';
import { ErrorBoundary } from '../ErrorBoundary';
import { Tooltip } from './Tooltip';

interface TopbarProps {
    documentTitle: string;
    hasPro: boolean;
    isDirty: boolean;
    canUndo: boolean;
    canRedo: boolean;
    viewport: ViewportMode;
    customViewportWidth?: number | null;
    editorMode: EditorMode;
    statusMessage: string | null;
    previewUrl?: string;
    topbarSlots: SlotRegistration[];
    onUndo: () => void;
    onRedo: () => void;
    onViewportChange: (mode: ViewportMode) => void;
    onCustomViewportWidthChange?: (width: number | null) => void;
    onToggleMode: () => void;
    onOpenFinder: () => void;
    onOpenHistory?: () => void;
    onOpenTemplates?: () => void;
    onOpenElementorImport?: () => void;
    onOpenTokens: () => void;
    onSaveDraft: () => void;
    onPublish: () => void;
}

export function Topbar({
    documentTitle,
    hasPro,
    isDirty,
    canUndo,
    canRedo,
    viewport,
    customViewportWidth = null,
    editorMode,
    statusMessage,
    previewUrl,
    topbarSlots,
    onUndo,
    onRedo,
    onViewportChange,
    onCustomViewportWidthChange,
    onToggleMode,
    onOpenFinder,
    onOpenHistory,
    onOpenTemplates,
    onOpenElementorImport,
    onOpenTokens,
    onSaveDraft,
    onPublish,
}: TopbarProps) {
    return (
        <header className="flex flex-wrap items-center justify-between gap-2 border-b border-[#343E52] bg-[#111521] px-4 py-2 text-[#F4F6FA]">
            <div className="flex items-center gap-3">
                <Tooltip label="ویرایشگر صفحه‌ساز نوورا">
                    <svg width="22" height="22" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <polygon points="4,28 4,4 11,4 21,20 21,4 28,4 28,28 21,28 11,12 11,28" fill="#6658E8" />
                        <polygon points="11,4 21,20 21,12 15,4" fill="#C7F36B" />
                    </svg>
                </Tooltip>
                <span className="font-semibold">{documentTitle}</span>
                <Tooltip label={hasPro ? 'امکانات پرو فعال هستند' : 'فقط بلوک‌های رایگان فعال هستند'}>
                    <span
                        className={`inline-flex items-center gap-1 rounded px-2.5 py-0.5 text-[11px] font-semibold ${
                            hasPro ? 'bg-[#C7F36B] text-[#111521]' : 'bg-[#252C3A] text-[#D5DCE6]'
                        }`}
                    >
                        {hasPro ? 'نسخه پرو فعال' : 'نسخه رایگان'}
                    </span>
                </Tooltip>
                {isDirty && (
                    <Tooltip label="تغییرات شما هنوز ذخیره نشده است">
                        <span className="rounded bg-amber-400/20 px-2 py-0.5 text-xs text-amber-300">ذخیره‌نشده</span>
                    </Tooltip>
                )}
            </div>

            <div className="flex items-center gap-1">
                <Tooltip label="بازگردانی آخرین تغییر" shortcut="Ctrl+Z">
                    <button
                        type="button"
                        onClick={onUndo}
                        disabled={!canUndo}
                        aria-label="بازگردانی"
                        className="cursor-pointer rounded p-2 hover:bg-[#252C3A] disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <Undo2 className="h-4 w-4" aria-hidden="true" />
                    </button>
                </Tooltip>
                <Tooltip label="تکرار تغییر بازگردانده‌شده" shortcut="Ctrl+Y">
                    <button
                        type="button"
                        onClick={onRedo}
                        disabled={!canRedo}
                        aria-label="تکرار"
                        className="cursor-pointer rounded p-2 hover:bg-[#252C3A] disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <Redo2 className="h-4 w-4" aria-hidden="true" />
                    </button>
                </Tooltip>
                <div className="mx-2 h-5 w-px bg-[#343E52]" />
                {(['desktop', 'tablet', 'mobile'] as const).map((mode) => {
                    const Icon = mode === 'desktop' ? Monitor : mode === 'tablet' ? Tablet : Smartphone;
                    const label = mode === 'desktop' ? 'دسکتاپ' : mode === 'tablet' ? 'تبلت' : 'موبایل';
                    const tip =
                        mode === 'desktop'
                            ? 'پیش‌نمایش دسکتاپ (عرض کامل)'
                            : mode === 'tablet'
                              ? 'پیش‌نمایش تبلت (768px)'
                              : 'پیش‌نمایش موبایل (390px)';
                    return (
                        <Tooltip key={mode} label={tip}>
                            <button
                                type="button"
                                onClick={() => {
                                    onCustomViewportWidthChange?.(null);
                                    onViewportChange(mode);
                                }}
                                aria-label={label}
                                aria-pressed={viewport === mode && customViewportWidth === null}
                                className={`cursor-pointer rounded p-2 ${
                                    viewport === mode && customViewportWidth === null ? 'bg-[#6658E8] text-white' : 'hover:bg-[#252C3A]'
                                }`}
                            >
                                <Icon className="h-4 w-4" aria-hidden="true" />
                            </button>
                        </Tooltip>
                    );
                })}
                {onCustomViewportWidthChange && (
                    <Tooltip label="عرض دلخواه پیش‌نمایش (px)">
                        <input
                            type="number"
                            min={320}
                            max={1920}
                            dir="ltr"
                            aria-label="عرض دلخواه بوم"
                            placeholder="px"
                            value={customViewportWidth ?? ''}
                            onChange={(e) => {
                                const raw = e.target.value.trim();
                                if (raw === '') {
                                    onCustomViewportWidthChange(null);
                                    return;
                                }
                                const parsed = Number(raw);
                                if (Number.isFinite(parsed) && parsed >= 320 && parsed <= 1920) {
                                    onCustomViewportWidthChange(parsed);
                                }
                            }}
                            className="w-16 rounded border border-[#343E52] bg-[#252C3A] px-1.5 py-1 text-center font-mono text-[11px] text-[#F4F6FA] focus:border-[#6658E8] focus:outline-none"
                        />
                    </Tooltip>
                )}
                <div className="mx-2 h-5 w-px bg-[#343E52]" />
                <Tooltip label={editorMode === 'simple' ? 'تغییر به حالت پیشرفته (همه تنظیمات CSS و لایه‌ها)' : 'بازگشت به حالت ساده (محتوا و ظاهر سریع)'}>
                    <button
                        type="button"
                        onClick={onToggleMode}
                        aria-pressed={editorMode === 'advanced'}
                        className={`cursor-pointer rounded border px-2.5 py-1.5 text-xs font-medium ${
                            editorMode === 'advanced'
                                ? 'border-[#6658E8] bg-[#6658E8]/20 text-white'
                                : 'border-[#343E52] bg-[#252C3A] text-[#D5DCE6] hover:border-[#6658E8]'
                        }`}
                    >
                        {editorMode === 'simple' ? 'حالت ساده' : 'حالت پیشرفته'}
                    </button>
                </Tooltip>
                {editorMode === 'advanced' && (
                    <Tooltip label="جستجوی سریع بلوک، لایه و عملیات" shortcut="Ctrl+K">
                        <button
                            type="button"
                            onClick={onOpenFinder}
                            aria-label="جستجوی سریع"
                            className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                        >
                            <Search className="h-3.5 w-3.5 text-[#D5DCE6]" aria-hidden="true" />
                            جستجو
                        </button>
                    </Tooltip>
                )}
                {onOpenHistory && (
                    <Tooltip label="تاریخچه نسخه‌ها و بازگردانی">
                        <button
                            type="button"
                            onClick={onOpenHistory}
                            aria-label="تاریخچه"
                            className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                        >
                            <History className="h-3.5 w-3.5 text-[#D5DCE6]" aria-hidden="true" />
                            تاریخچه
                        </button>
                    </Tooltip>
                )}
                {onOpenTemplates && (
                    <Tooltip label="کتابخانه قالب‌ها (ذخیره، درج، Import/Export JSON)">
                        <button
                            type="button"
                            onClick={onOpenTemplates}
                            className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                        >
                            <LayoutTemplate className="h-3.5 w-3.5 text-[#C7F36B]" aria-hidden="true" />
                            قالب‌ها
                        </button>
                    </Tooltip>
                )}
                {onOpenElementorImport && (
                    <Tooltip label="وارد کردن فایل JSON از Elementor">
                        <button
                            type="button"
                            onClick={onOpenElementorImport}
                            className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                        >
                            <FileUp className="h-3.5 w-3.5 text-[#C7F36B]" aria-hidden="true" />
                            وارد کردن از Elementor
                        </button>
                    </Tooltip>
                )}
                <Tooltip label="تنظیمات رنگ‌ها و توکن‌های سراسری صفحه">
                    <button
                        type="button"
                        onClick={onOpenTokens}
                        className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                    >
                        <Palette className="h-3.5 w-3.5 text-[#78C9D4]" aria-hidden="true" />
                        توکن‌ها
                    </button>
                </Tooltip>
            </div>

            <div className="flex items-center gap-2">
                {statusMessage && (
                    <span className="rounded bg-[#C7F36B] px-2.5 py-1 text-xs font-semibold text-[#111521]">
                        {statusMessage}
                    </span>
                )}
                {topbarSlots.map((slot) => {
                    const SlotComp = slot.component;
                    return (
                        <ErrorBoundary key={slot.id} label={slot.source}>
                            <SlotComp />
                        </ErrorBoundary>
                    );
                })}
                {previewUrl && (
                    <Tooltip label="باز کردن پیش‌نمایش زنده در تب جدید">
                        <a
                            href={previewUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="rounded border border-[#343E52] px-2.5 py-1.5 text-xs hover:bg-[#252C3A]"
                        >
                            مشاهده
                        </a>
                    </Tooltip>
                )}
                <Tooltip label="ذخیره تغییرات به عنوان پیش‌نویس" shortcut="Ctrl+S">
                    <button
                        type="button"
                        onClick={onSaveDraft}
                        className="cursor-pointer rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                    >
                        ذخیره پیش‌نویس
                    </button>
                </Tooltip>
                <Tooltip label="کامپایل و انتشار عمومی این صفحه">
                    <button
                        type="button"
                        onClick={onPublish}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded bg-[#6658E8] px-3.5 py-1.5 text-sm font-medium text-white hover:bg-[#5345D6]"
                    >
                        <UploadCloud className="h-4 w-4" aria-hidden="true" />
                        انتشار
                    </button>
                </Tooltip>
            </div>
        </header>
    );
}
