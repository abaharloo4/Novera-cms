import { useState } from 'react';
import { Palette } from 'lucide-react';
import { Tooltip } from '../Tooltip';
import { ColorPickerModal } from './ColorPickerModal';
import { isValidHexColor } from './colorUtils';

interface ColorTokenControlProps {
    label: string;
    value: string;
    placeholder?: string;
    siteTokens?: Record<string, string>;
    onChange: (value: string) => void;
}

export function ColorTokenControl({
    label,
    value,
    placeholder = '#111521',
    siteTokens = {},
    onChange,
}: ColorTokenControlProps) {
    const [open, setOpen] = useState(false);
    const previewBg = value && value.trim() !== '' ? value : placeholder;

    return (
        <div className="block text-xs">
            <span className="mb-1 block font-medium text-stone-500">{label}</span>
            <div className="flex items-center gap-1">
                <Tooltip label={`انتخاب رنگ ${label}`}>
                    <button
                        type="button"
                        aria-label={`باز کردن پالت رنگ ${label}`}
                        onClick={() => setOpen(true)}
                        className="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded border border-stone-300 bg-white p-0.5 hover:border-[#6658E8]"
                    >
                        <span
                            className="h-full w-full rounded-[2px] border border-black/10"
                            style={{ backgroundColor: isValidHexColor(previewBg) || previewBg.startsWith('rgba(') ? previewBg : placeholder }}
                        />
                    </button>
                </Tooltip>
                <input
                    type="text"
                    value={value}
                    placeholder={placeholder}
                    onChange={(e) => onChange(e.target.value)}
                    className="min-w-0 flex-1 rounded border border-stone-300 px-2 py-1 font-mono text-[11px] focus:border-[#6658E8] focus:outline-none"
                />
                <Tooltip label="باز کردن مودال انتخاب رنگ و توکن‌ها">
                    <button
                        type="button"
                        aria-label={`انتخابگر پیشرفته ${label}`}
                        onClick={() => setOpen(true)}
                        className="cursor-pointer rounded border border-stone-300 p-1.5 text-stone-500 hover:border-[#6658E8] hover:text-[#6658E8]"
                    >
                        <Palette className="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                </Tooltip>
            </div>

            <ColorPickerModal
                open={open}
                label={label}
                value={value}
                siteTokens={siteTokens}
                onApply={onChange}
                onClose={() => setOpen(false)}
            />
        </div>
    );
}
