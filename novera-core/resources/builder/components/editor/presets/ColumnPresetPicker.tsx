import { Plus } from 'lucide-react';
import { Tooltip } from '../Tooltip';
import { COLUMN_PRESETS } from './presetUtils';

interface ColumnPresetPickerProps {
    onSelectPreset: (presetId: string) => void;
}

export function ColumnPresetPicker({ onSelectPreset }: ColumnPresetPickerProps) {
    return (
        <div className="flex flex-wrap items-center justify-center gap-2 rounded-lg border border-dashed border-stone-300 bg-white/90 px-3 py-2">
            <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-stone-600">
                <Plus className="h-3.5 w-3.5 text-[#6658E8]" aria-hidden="true" />
                افزودن ساختار بخش:
            </span>
            <div className="flex flex-wrap items-center gap-1.5">
                {COLUMN_PRESETS.map((preset) => (
                    <Tooltip key={preset.id} label={`درج بخش با ساختار ${preset.label}`} position="top">
                        <button
                            type="button"
                            onClick={() => onSelectPreset(preset.id)}
                            aria-label={`افزودن بخش ${preset.label}`}
                            className="flex h-8 w-16 cursor-pointer items-stretch gap-0.5 rounded border border-stone-300 bg-stone-50 p-1 hover:border-[#6658E8] hover:bg-[#6658E8]/5"
                        >
                            {preset.fractions.map((fr, idx) => (
                                <span
                                    key={idx}
                                    style={{ flexGrow: fr }}
                                    className="rounded-[2px] bg-[#6658E8]/30"
                                />
                            ))}
                        </button>
                    </Tooltip>
                ))}
            </div>
        </div>
    );
}
