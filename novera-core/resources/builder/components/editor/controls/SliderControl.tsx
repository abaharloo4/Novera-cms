interface SliderControlProps {
    label: string;
    value: string | number;
    min?: number;
    max?: number;
    step?: number;
    onChange: (value: number) => void;
}

export function SliderControl({ label, value, min = 0, max = 200, step = 1, onChange }: SliderControlProps) {
    const numeric = typeof value === 'number' ? value : Number(value) || 0;

    return (
        <div className="space-y-1 text-xs">
            <div className="flex items-center justify-between">
                <span className="font-medium text-stone-600">{label}</span>
                <input
                    type="number"
                    min={min}
                    max={max}
                    step={step}
                    value={numeric}
                    onChange={(e) => onChange(Number(e.target.value))}
                    className="w-16 rounded border border-stone-300 px-1.5 py-0.5 text-center font-mono text-[11px] focus:border-[#6658E8] focus:outline-none"
                />
            </div>
            <input
                type="range"
                min={min}
                max={max}
                step={step}
                value={numeric}
                onChange={(e) => onChange(Number(e.target.value))}
                className="w-full cursor-pointer accent-[#6658E8]"
            />
        </div>
    );
}
