import { useEffect, useState } from 'react';
import { RotateCcw, X } from 'lucide-react';
import { calculateContrastRatio, DEFAULT_PALETTE_SWATCHES, hexToRgbaString, isValidHexColor } from './colorUtils';

interface ColorPickerModalProps {
    open: boolean;
    label: string;
    value: string;
    siteTokens?: Record<string, string>;
    onApply: (value: string) => void;
    onClose: () => void;
}

export function ColorPickerModal({
    open,
    label,
    value,
    siteTokens = {},
    onApply,
    onClose,
}: ColorPickerModalProps) {
    const [hex, setHex] = useState(isValidHexColor(value) ? value : '#6658E8');
    const [opacity, setOpacity] = useState(1);

    useEffect(() => {
        if (!open) return;
        if (isValidHexColor(value)) {
            setHex(value);
            setOpacity(1);
        } else {
            setHex('#6658E8');
            setOpacity(1);
        }
    }, [open, value]);

    if (!open) return null;

    const resolvedColor = isValidHexColor(hex) ? hexToRgbaString(hex, opacity) : hex;
    const contrastWhite = isValidHexColor(hex) ? calculateContrastRatio(hex, '#FFFFFF') : null;
    const contrastDark = isValidHexColor(hex) ? calculateContrastRatio(hex, '#111521') : null;
    const tokenEntries = Object.entries(siteTokens).filter(([, v]) => typeof v === 'string' && v.trim() !== '');

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
            role="dialog"
            aria-modal="true"
            aria-label={`انتخاب رنگ: ${label}`}
            onClick={onClose}
            onKeyDown={(e) => {
                if (e.key === 'Escape') {
                    e.stopPropagation();
                    onClose();
                }
            }}
        >
            <div
                className="w-full max-w-sm overflow-hidden rounded-lg border border-stone-300 bg-white shadow-2xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-stone-200 bg-[#111521] px-4 py-2.5 text-white">
                    <h3 className="text-xs font-bold">انتخاب رنگ: {label}</h3>
                    <button
                        type="button"
                        aria-label="بستن"
                        onClick={onClose}
                        className="cursor-pointer rounded p-1 text-stone-300 hover:bg-[#252C3A] hover:text-white"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div className="space-y-4 p-4 text-xs">
                    <div className="flex items-center gap-3">
                        <input
                            type="color"
                            aria-label="پالت رنگ سیستمی"
                            value={isValidHexColor(hex) ? hex : '#6658E8'}
                            onChange={(e) => setHex(e.target.value.toUpperCase())}
                            className="h-14 w-14 shrink-0 cursor-pointer rounded border border-stone-300 bg-white p-0.5"
                        />
                        <div className="min-w-0 flex-1 space-y-2">
                            <label className="block">
                                <span className="mb-1 block text-[11px] font-medium text-stone-600">کد رنگ (HEX)</span>
                                <input
                                    type="text"
                                    value={hex}
                                    onChange={(e) => setHex(e.target.value)}
                                    className="w-full rounded border border-stone-300 px-2.5 py-1.5 font-mono text-xs focus:border-[#6658E8] focus:outline-none"
                                />
                            </label>
                            <div className="space-y-0.5">
                                <div className="flex items-center justify-between text-[11px] text-stone-600">
                                    <span>شفافیت (Opacity)</span>
                                    <span className="font-mono">{Math.round(opacity * 100)}%</span>
                                </div>
                                <input
                                    type="range"
                                    min={0}
                                    max={1}
                                    step={0.05}
                                    value={opacity}
                                    onChange={(e) => setOpacity(Number(e.target.value))}
                                    className="w-full cursor-pointer accent-[#6658E8]"
                                />
                            </div>
                        </div>
                    </div>

                    <div className="flex items-center justify-between rounded border border-stone-200 bg-stone-50 px-3 py-2">
                        <div className="flex items-center gap-2">
                            <span
                                className="h-6 w-6 rounded border border-stone-300"
                                style={{ backgroundColor: resolvedColor }}
                            />
                            <span className="font-mono text-[11px] text-stone-700">{resolvedColor}</span>
                        </div>
                        {contrastWhite !== null && contrastDark !== null && (
                            <div className="flex items-center gap-2 font-mono text-[10px]">
                                <span className={contrastWhite >= 4.5 ? 'text-emerald-700' : 'text-amber-700'}>
                                    سفید {contrastWhite}:1
                                </span>
                                <span className={contrastDark >= 4.5 ? 'text-emerald-700' : 'text-amber-700'}>
                                    تیره {contrastDark}:1
                                </span>
                            </div>
                        )}
                    </div>

                    {tokenEntries.length > 0 && (
                        <div className="space-y-1.5">
                            <span className="block text-[11px] font-semibold text-stone-600">توکن‌های سراسری سایت</span>
                            <div className="flex flex-wrap gap-1.5">
                                {tokenEntries.map(([key, tokenVal]) => (
                                    <button
                                        key={key}
                                        type="button"
                                        onClick={() => {
                                            setHex(tokenVal);
                                            setOpacity(1);
                                        }}
                                        className="inline-flex cursor-pointer items-center gap-1.5 rounded border border-stone-200 bg-white px-2 py-1 text-[11px] hover:border-[#6658E8]"
                                    >
                                        <span className="h-3 w-3 rounded border border-stone-300" style={{ backgroundColor: tokenVal }} />
                                        <span>{key}</span>
                                    </button>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="space-y-1.5">
                        <span className="block text-[11px] font-semibold text-stone-600">پالت پیشنهادی نوورا</span>
                        <div className="grid grid-cols-7 gap-1.5">
                            {DEFAULT_PALETTE_SWATCHES.map((swatch) => (
                                <button
                                    key={swatch.value}
                                    type="button"
                                    title={`${swatch.label} (${swatch.value})`}
                                    aria-label={swatch.label}
                                    onClick={() => {
                                        setHex(swatch.value);
                                        setOpacity(1);
                                    }}
                                    className={`h-7 cursor-pointer rounded border transition-transform hover:scale-105 ${
                                        hex.toUpperCase() === swatch.value.toUpperCase()
                                            ? 'border-[#6658E8] ring-2 ring-[#6658E8]/40'
                                            : 'border-stone-300'
                                    }`}
                                    style={{ backgroundColor: swatch.value }}
                                />
                            ))}
                        </div>
                    </div>

                    <div className="flex items-center justify-between border-t border-stone-200 pt-3">
                        <button
                            type="button"
                            onClick={() => {
                                onApply('');
                                onClose();
                            }}
                            className="inline-flex cursor-pointer items-center gap-1 rounded border border-stone-300 px-2.5 py-1.5 text-stone-600 hover:bg-stone-100"
                        >
                            <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                            پاک کردن
                        </button>
                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                onClick={onClose}
                                className="cursor-pointer rounded border border-stone-300 px-3 py-1.5 text-stone-700 hover:bg-stone-100"
                            >
                                انصراف
                            </button>
                            <button
                                type="button"
                                onClick={() => {
                                    onApply(resolvedColor);
                                    onClose();
                                }}
                                className="cursor-pointer rounded bg-[#6658E8] px-3.5 py-1.5 font-medium text-white hover:bg-[#5345D6]"
                            >
                                اعمال رنگ
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
