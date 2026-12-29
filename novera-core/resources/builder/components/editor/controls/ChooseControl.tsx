import type { FieldOption } from '../../../types';

interface ChooseControlProps {
    label: string;
    value: string;
    options: Array<FieldOption | string>;
    onChange: (value: string) => void;
}

export function ChooseControl({ label, value, options, onChange }: ChooseControlProps) {
    return (
        <div className="text-xs">
            <span className="mb-1 block font-medium text-stone-600">{label}</span>
            <div className="flex flex-wrap gap-1 rounded border border-stone-200 bg-stone-50 p-0.5">
                {options.map((opt) => {
                    const normalized = typeof opt === 'string' ? { label: opt, value: opt } : opt;
                    const active = value === normalized.value;
                    return (
                        <button
                            key={normalized.value}
                            type="button"
                            aria-pressed={active}
                            onClick={() => onChange(normalized.value)}
                            className={`flex-1 cursor-pointer rounded px-2 py-1 text-[11px] font-medium ${
                                active ? 'bg-[#6658E8] text-white' : 'text-stone-600 hover:bg-white'
                            }`}
                        >
                            {normalized.label}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
