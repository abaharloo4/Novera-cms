import { useState } from 'react';
import { Link2, Unlink2 } from 'lucide-react';
import { Tooltip } from '../Tooltip';

interface DimensionsControlProps {
    label: string;
    prefix: 'padding' | 'margin';
    readValue: (prop: string) => string;
    onChange: (prop: string, value: number | '') => void;
}

const SIDES = [
    { key: 'block_start', label: 'بالا' },
    { key: 'inline_end', label: 'پایان' },
    { key: 'block_end', label: 'پایین' },
    { key: 'inline_start', label: 'شروع' },
] as const;

export function DimensionsControl({ label, prefix, readValue, onChange }: DimensionsControlProps) {
    const [linked, setLinked] = useState(false);

    const handleSideChange = (sideKey: string, raw: string) => {
        const parsed = raw === '' ? '' : Number(raw);
        if (linked) {
            for (const side of SIDES) {
                onChange(`${prefix}_${side.key}`, parsed);
            }
            return;
        }
        onChange(`${prefix}_${sideKey}`, parsed);
    };

    return (
        <div className="space-y-1.5 text-xs">
            <div className="flex items-center justify-between">
                <span className="font-medium text-stone-600">{label} (px)</span>
                <Tooltip label={linked ? 'جدا کردن مقادیر جهات' : 'همگام‌سازی هر چهار جهت'}>
                    <button
                        type="button"
                        onClick={() => setLinked((prev) => !prev)}
                        aria-label={linked ? 'جدا کردن جهات' : 'همگام‌سازی جهات'}
                        aria-pressed={linked}
                        className={`cursor-pointer rounded p-1 ${
                            linked ? 'bg-[#6658E8]/15 text-[#6658E8]' : 'text-stone-500 hover:bg-stone-100'
                        }`}
                    >
                        {linked ? <Link2 className="h-3.5 w-3.5" aria-hidden="true" /> : <Unlink2 className="h-3.5 w-3.5" aria-hidden="true" />}
                    </button>
                </Tooltip>
            </div>
            <div className="grid grid-cols-4 gap-1">
                {SIDES.map((side) => {
                    const prop = `${prefix}_${side.key}`;
                    return (
                        <label key={side.key} className="block">
                            <span className="mb-0.5 block text-center text-[10px] text-stone-500">{side.label}</span>
                            <input
                                type="number"
                                value={readValue(prop)}
                                onChange={(e) => handleSideChange(side.key, e.target.value)}
                                className="w-full rounded border border-stone-300 px-1 py-1 text-center text-xs focus:border-[#6658E8] focus:outline-none"
                            />
                        </label>
                    );
                })}
            </div>
        </div>
    );
}
