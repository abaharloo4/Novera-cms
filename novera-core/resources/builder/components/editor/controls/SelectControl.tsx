import type { FieldOption } from '../../../types';

interface SelectControlProps {
    label: string;
    value: string;
    options: Array<FieldOption | string>;
    onChange: (value: string) => void;
}

export function SelectControl({ label, value, options, onChange }: SelectControlProps) {
    return (
        <label className="block text-xs">
            <span className="mb-1 block font-medium text-stone-600">{label}</span>
            <select
                value={value}
                onChange={(e) => onChange(e.target.value)}
                className="w-full rounded border border-stone-300 bg-white px-2 py-1.5 text-xs focus:border-[#6658E8] focus:outline-none"
            >
                {options.map((opt) => {
                    const normalized = typeof opt === 'string' ? { label: opt, value: opt } : opt;
                    return (
                        <option key={normalized.value} value={normalized.value}>
                            {normalized.label}
                        </option>
                    );
                })}
            </select>
        </label>
    );
}
