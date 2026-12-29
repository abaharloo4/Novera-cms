import { Image as ImageIcon } from 'lucide-react';
import type { SettingFieldSchema } from '../../../types';
import { SETTING_LABELS } from '../constants';
import { ChooseControl } from './ChooseControl';
import { RepeaterControl } from './RepeaterControl';
import { SelectControl } from './SelectControl';
import { SliderControl } from './SliderControl';
import { evaluateFieldCondition } from './controlUtils';

interface ControlRendererProps {
    fieldKey: string;
    schema: SettingFieldSchema;
    settings: Record<string, unknown>;
    onChange: (key: string, value: unknown) => void;
    onOpenMedia: (key: string) => void;
}

export function ControlRenderer({ fieldKey, schema, settings, onChange, onOpenMedia }: ControlRendererProps) {
    if (!evaluateFieldCondition(schema.condition, settings)) {
        return null;
    }

    const label = schema.label ?? SETTING_LABELS[fieldKey] ?? fieldKey;
    const rawValue = settings[fieldKey];

    if (schema.type === 'select' && Array.isArray(schema.options)) {
        return (
            <SelectControl
                label={label}
                value={String(rawValue ?? schema.default ?? '')}
                options={schema.options}
                onChange={(val) => onChange(fieldKey, val)}
            />
        );
    }

    if (schema.type === 'choose' && Array.isArray(schema.options)) {
        return (
            <ChooseControl
                label={label}
                value={String(rawValue ?? schema.default ?? '')}
                options={schema.options}
                onChange={(val) => onChange(fieldKey, val)}
            />
        );
    }

    if (schema.type === 'slider') {
        return (
            <SliderControl
                label={label}
                value={typeof rawValue === 'number' || typeof rawValue === 'string' ? rawValue : 0}
                min={schema.min}
                max={schema.max}
                step={schema.step}
                onChange={(val) => onChange(fieldKey, val)}
            />
        );
    }

    if (schema.type === 'repeater' && schema.fields) {
        return (
            <RepeaterControl
                label={label}
                value={rawValue}
                fields={schema.fields}
                onChange={(items) => onChange(fieldKey, items)}
            />
        );
    }

    if (schema.type === 'textarea' || schema.type === 'richtext') {
        return (
            <label className="block text-xs">
                <span className="mb-1 block font-medium text-stone-600">{label}</span>
                <textarea
                    rows={3}
                    value={String(rawValue ?? '')}
                    placeholder={schema.placeholder}
                    onChange={(e) => onChange(fieldKey, e.target.value)}
                    className="w-full rounded border border-stone-300 px-2 py-1 text-sm focus:border-[#6658E8] focus:outline-none"
                />
            </label>
        );
    }

    if (schema.type === 'toggle' || schema.type === 'boolean') {
        return (
            <label className="inline-flex cursor-pointer items-center gap-2 text-xs">
                <input
                    type="checkbox"
                    checked={Boolean(rawValue)}
                    onChange={(e) => onChange(fieldKey, e.target.checked)}
                    className="rounded border-stone-300 text-[#6658E8]"
                />
                <span className="font-medium text-stone-700">{label}</span>
            </label>
        );
    }

    if (schema.type === 'media') {
        return (
            <div className="text-xs">
                <span className="mb-1 block font-medium text-stone-600">{label}</span>
                <div className="flex gap-1">
                    <input
                        type="text"
                        value={String(rawValue ?? '')}
                        onChange={(e) => onChange(fieldKey, e.target.value)}
                        className="min-w-0 flex-1 rounded border border-stone-300 px-2 py-1 text-sm"
                    />
                    <button
                        type="button"
                        onClick={() => onOpenMedia(fieldKey)}
                        className="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded border border-stone-300 px-2 py-1 text-xs hover:bg-stone-100"
                    >
                        <ImageIcon className="h-3.5 w-3.5" aria-hidden="true" />
                        انتخاب
                    </button>
                </div>
            </div>
        );
    }

    return (
        <label className="block text-xs">
            <span className="mb-1 block font-medium text-stone-600">{label}</span>
            <input
                type={schema.type === 'number' ? 'number' : schema.type === 'url' ? 'url' : 'text'}
                value={String(rawValue ?? '')}
                placeholder={schema.placeholder}
                onChange={(e) => onChange(fieldKey, schema.type === 'number' ? Number(e.target.value) : e.target.value)}
                className="w-full rounded border border-stone-300 px-2 py-1 text-sm focus:border-[#6658E8] focus:outline-none"
            />
        </label>
    );
}
