import { Plus, Trash2 } from 'lucide-react';
import type { SettingFieldSchema } from '../../../types';

interface RepeaterControlProps {
    label: string;
    value: unknown;
    fields: Record<string, SettingFieldSchema>;
    onChange: (items: Array<Record<string, string>>) => void;
}

function normalizeItems(raw: unknown): Array<Record<string, string>> {
    if (Array.isArray(raw)) {
        return raw.map((item) => (typeof item === 'object' && item !== null ? (item as Record<string, string>) : {}));
    }
    return [];
}

export function RepeaterControl({ label, value, fields, onChange }: RepeaterControlProps) {
    const items = normalizeItems(value);
    const fieldEntries = Object.entries(fields);

    const addItem = () => {
        const empty: Record<string, string> = {};
        for (const [k, s] of fieldEntries) {
            empty[k] = typeof s.default === 'string' ? s.default : '';
        }
        onChange([...items, empty]);
    };

    const updateItem = (idx: number, key: string, nextVal: string) => {
        const next = items.map((item, i) => (i === idx ? { ...item, [key]: nextVal } : item));
        onChange(next);
    };

    const removeItem = (idx: number) => {
        onChange(items.filter((_, i) => i !== idx));
    };

    return (
        <div className="space-y-2 text-xs">
            <div className="flex items-center justify-between">
                <span className="font-medium text-stone-600">{label}</span>
                <button
                    type="button"
                    onClick={addItem}
                    className="inline-flex cursor-pointer items-center gap-1 rounded border border-[#6658E8]/40 bg-[#6658E8]/5 px-2 py-0.5 text-[11px] font-medium text-[#6658E8] hover:bg-[#6658E8]/10"
                >
                    <Plus className="h-3 w-3" aria-hidden="true" />
                    افزودن
                </button>
            </div>
            <div className="space-y-2">
                {items.map((item, idx) => (
                    <div key={idx} className="space-y-1.5 rounded border border-stone-200 bg-stone-50 p-2">
                        <div className="flex items-center justify-between">
                            <span className="text-[10px] font-semibold text-stone-500">آیتم {idx + 1}</span>
                            <button
                                type="button"
                                aria-label={`حذف آیتم ${idx + 1}`}
                                onClick={() => removeItem(idx)}
                                className="cursor-pointer rounded p-0.5 text-red-600 hover:bg-red-50"
                            >
                                <Trash2 className="h-3 w-3" aria-hidden="true" />
                            </button>
                        </div>
                        {fieldEntries.map(([fKey, fSchema]) => (
                            <label key={fKey} className="block">
                                <span className="mb-0.5 block text-[10px] text-stone-500">{fSchema.label ?? fKey}</span>
                                <input
                                    type="text"
                                    value={String(item[fKey] ?? '')}
                                    onChange={(e) => updateItem(idx, fKey, e.target.value)}
                                    className="w-full rounded border border-stone-300 bg-white px-2 py-1 text-xs focus:border-[#6658E8] focus:outline-none"
                                />
                            </label>
                        ))}
                    </div>
                ))}
                {items.length === 0 && (
                    <p className="rounded border border-dashed border-stone-300 py-2 text-center text-[11px] text-stone-400">
                        موردی اضافه نشده است
                    </p>
                )}
            </div>
        </div>
    );
}
