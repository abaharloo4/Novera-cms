import { Monitor, Palette, Redo2, Smartphone, Tablet, Undo2, UploadCloud } from 'lucide-react';
import type { EditorMode, SlotRegistration, ViewportMode } from '../../types';
import { ErrorBoundary } from '../ErrorBoundary';

interface TopbarProps {
    documentTitle: string;
    hasPro: boolean;
    isDirty: boolean;
    canUndo: boolean;
    canRedo: boolean;
    viewport: ViewportMode;
    editorMode: EditorMode;
    statusMessage: string | null;
    previewUrl?: string;
    topbarSlots: SlotRegistration[];
    onUndo: () => void;
    onRedo: () => void;
    onViewportChange: (mode: ViewportMode) => void;
    onToggleMode: () => void;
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
    editorMode,
    statusMessage,
    previewUrl,
    topbarSlots,
    onUndo,
    onRedo,
    onViewportChange,
    onToggleMode,
    onOpenTokens,
    onSaveDraft,
    onPublish,
}: TopbarProps) {
    return (
        <header className="flex flex-wrap items-center justify-between gap-2 border-b border-[#343E52] bg-[#111521] px-4 py-2 text-[#F4F6FA]">
            <div className="flex items-center gap-3">
                <svg width="22" height="22" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <polygon points="4,28 4,4 11,4 21,20 21,4 28,4 28,28 21,28 11,12 11,28" fill="#6658E8" />
                    <polygon points="11,4 21,20 21,12 15,4" fill="#C7F36B" />
                </svg>
                <span className="font-semibold">{documentTitle}</span>
                <span
                    className={`inline-flex items-center gap-1 rounded px-2.5 py-0.5 text-[11px] font-semibold ${
                        hasPro ? 'bg-[#C7F36B] text-[#111521]' : 'bg-[#252C3A] text-[#D5DCE6]'
                    }`}
                >
                    {hasPro ? 'نسخه پرو فعال' : 'نسخه رایگان'}
                </span>
                {isDirty && (
                    <span className="rounded bg-amber-400/20 px-2 py-0.5 text-xs text-amber-300">ذخیره‌نشده</span>
                )}
            </div>

            <div className="flex items-center gap-1">
                <button
                    type="button"
                    onClick={onUndo}
                    disabled={!canUndo}
                    aria-label="بازگردانی"
                    className="cursor-pointer rounded p-2 hover:bg-[#252C3A] disabled:cursor-not-allowed disabled:opacity-40"
                >
                    <Undo2 className="h-4 w-4" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    onClick={onRedo}
                    disabled={!canRedo}
                    aria-label="تکرار"
                    className="cursor-pointer rounded p-2 hover:bg-[#252C3A] disabled:cursor-not-allowed disabled:opacity-40"
                >
                    <Redo2 className="h-4 w-4" aria-hidden="true" />
                </button>
                <div className="mx-2 h-5 w-px bg-[#343E52]" />
                {(['desktop', 'tablet', 'mobile'] as const).map((mode) => {
                    const Icon = mode === 'desktop' ? Monitor : mode === 'tablet' ? Tablet : Smartphone;
                    const label = mode === 'desktop' ? 'دسکتاپ' : mode === 'tablet' ? 'تبلت' : 'موبایل';
                    return (
                        <button
                            key={mode}
                            type="button"
                            onClick={() => onViewportChange(mode)}
                            aria-label={label}
                            aria-pressed={viewport === mode}
                            className={`cursor-pointer rounded p-2 ${
                                viewport === mode ? 'bg-[#6658E8] text-white' : 'hover:bg-[#252C3A]'
                            }`}
                        >
                            <Icon className="h-4 w-4" aria-hidden="true" />
                        </button>
                    );
                })}
                <div className="mx-2 h-5 w-px bg-[#343E52]" />
                <button
                    type="button"
                    onClick={onToggleMode}
                    className="cursor-pointer rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                >
                    {editorMode === 'simple' ? 'حالت ساده' : 'حالت پیشرفته'}
                </button>
                <button
                    type="button"
                    onClick={onOpenTokens}
                    className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                >
                    <Palette className="h-3.5 w-3.5 text-[#78C9D4]" aria-hidden="true" />
                    توکن‌ها
                </button>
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
                    <a
                        href={previewUrl}
                        target="_blank"
                        rel="noreferrer"
                        className="rounded border border-[#343E52] px-2.5 py-1.5 text-xs hover:bg-[#252C3A]"
                    >
                        مشاهده
                    </a>
                )}
                <button
                    type="button"
                    onClick={onSaveDraft}
                    className="cursor-pointer rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                >
                    ذخیره پیش‌نویس
                </button>
                <button
                    type="button"
                    onClick={onPublish}
                    className="inline-flex cursor-pointer items-center gap-1.5 rounded bg-[#6658E8] px-3.5 py-1.5 text-sm font-medium text-white hover:bg-[#5345D6]"
                >
                    <UploadCloud className="h-4 w-4" aria-hidden="true" />
                    انتشار
                </button>
            </div>
        </header>
    );
}
