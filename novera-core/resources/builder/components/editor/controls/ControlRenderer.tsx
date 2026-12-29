import { Database, Image as ImageIcon, Link2 } from 'lucide-react';
import type { BoxValue, SettingFieldSchema } from '../../../types';
import { SETTING_LABELS } from '../constants';
import { ChooseControl } from './ChooseControl';
import { ColorTokenControl } from './ColorTokenControl';
import { RepeaterControl } from './RepeaterControl';
import { SelectControl } from './SelectControl';
import { SliderControl } from './SliderControl';
import { evaluateFieldCondition } from './controlUtils';

interface ControlRendererProps {
    fieldKey: string;
    schema: SettingFieldSchema;
    settings: Record<string, unknown>;
    siteTokens?: Record<string, string>;
    onChange: (key: string, value: unknown) => void;
    onOpenMedia: (key: string) => void;
}

export function ControlRenderer({
    fieldKey,
    schema,
    settings,
    siteTokens = {},
    onChange,
    onOpenMedia,
}: ControlRendererProps) {
    if (!evaluateFieldCondition(schema.condition, settings)) {
        return null;
    }

    if (schema.type === 'hidden') {
        return null;
    }

    const label = schema.label ?? SETTING_LABELS[fieldKey] ?? fieldKey;
    const rawValue = settings[fieldKey];

    const labelHeader = (
        <span className="mb-1 flex items-center justify-between gap-1 font-medium text-stone-600">
            <span>{label}</span>
            {schema.dynamic && (
                <span className="inline-flex items-center gap-0.5 rounded bg-stone-100 px-1 py-0.5 text-[10px] text-stone-500" title="پشتیبانی از داده‌ی پویا">
                    <Database className="h-2.5 w-2.5" aria-hidden="true" />
                    پویا
                </span>
            )}
        </span>
    );

    if (schema.type === 'heading') {
        return <h3 className="pt-2 text-xs font-bold text-[#111521]">{label}</h3>;
    }

    if (schema.type === 'divider') {
        return <hr className="my-2 border-stone-200" />;
    }

    if (schema.type === 'popover' && schema.fields) {
        return (
            <details className="rounded border border-stone-200 bg-stone-50/60 p-2 text-xs">
                <summary className="cursor-pointer font-semibold text-stone-700">{label}</summary>
                <div className="mt-2 space-y-2">
                    {Object.entries(schema.fields).map(([subKey, subSchema]) => (
                        <ControlRenderer
                            key={subKey}
                            fieldKey={subKey}
                            schema={subSchema}
                            settings={(typeof rawValue === 'object' && rawValue !== null ? rawValue : {}) as Record<string, unknown>}
                            siteTokens={siteTokens}
                            onChange={(k, v) => {
                                const prev = typeof rawValue === 'object' && rawValue !== null ? (rawValue as Record<string, unknown>) : {};
                                onChange(fieldKey, { ...prev, [k]: v });
                            }}
                            onOpenMedia={onOpenMedia}
                        />
                    ))}
                </div>
            </details>
        );
    }

    if (schema.type === 'color') {
        return (
            <ColorTokenControl
                label={label}
                value={typeof rawValue === 'string' ? rawValue : String(schema.default ?? '')}
                placeholder={schema.placeholder ?? '#111521'}
                siteTokens={siteTokens}
                onChange={(val) => onChange(fieldKey, val)}
            />
        );
    }

    if (schema.type === 'gradient' || schema.type === 'box_shadow' || schema.type === 'text_shadow' || schema.type === 'css_filter') {
        return (
            <label className="block text-xs">
                {labelHeader}
                <input
                    type="text"
                    value={String(rawValue ?? schema.default ?? '')}
                    placeholder={schema.placeholder}
                    onChange={(e) => onChange(fieldKey, e.target.value)}
                    className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px] focus:border-[#6658E8] focus:outline-none"
                />
            </label>
        );
    }

    if (schema.type === 'code') {
        return (
            <label className="block text-xs">
                {labelHeader}
                <textarea
                    rows={5}
                    dir="ltr"
                    value={String(rawValue ?? schema.default ?? '')}
                    placeholder={schema.placeholder}
                    onChange={(e) => onChange(fieldKey, e.target.value)}
                    className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px] focus:border-[#6658E8] focus:outline-none"
                />
            </label>
        );
    }

    if (schema.type === 'date_time') {
        return (
            <label className="block text-xs">
                {labelHeader}
                <input
                    type="datetime-local"
                    value={String(rawValue ?? schema.default ?? '')}
                    onChange={(e) => onChange(fieldKey, e.target.value)}
                    className="w-full rounded border border-stone-300 px-2 py-1 text-sm focus:border-[#6658E8] focus:outline-none"
                />
            </label>
        );
    }

    if (schema.type === 'typography') {
        const typo = (typeof rawValue === 'object' && rawValue !== null ? rawValue : {}) as Record<string, unknown>;
        const update = (k: string, v: unknown) => onChange(fieldKey, { ...typo, [k]: v });

        return (
            <div className="space-y-1.5 rounded border border-stone-200 p-2 text-xs">
                {labelHeader}
                <div className="grid grid-cols-2 gap-1.5">
                    <label className="block">
                        <span className="mb-0.5 block text-[10px] text-stone-500">اندازه (px)</span>
                        <input
                            type="number"
                            value={String(typo.font_size ?? '')}
                            onChange={(e) => update('font_size', e.target.value ? Number(e.target.value) : '')}
                            className="w-full rounded border border-stone-300 px-1.5 py-1 text-xs"
                        />
                    </label>
                    <label className="block">
                        <span className="mb-0.5 block text-[10px] text-stone-500">وزن</span>
                        <select
                            value={String(typo.font_weight ?? '')}
                            onChange={(e) => update('font_weight', e.target.value)}
                            className="w-full rounded border border-stone-300 px-1.5 py-1 text-xs"
                        >
                            <option value="">پیش‌فرض</option>
                            <option value="400">400</option>
                            <option value="500">500</option>
                            <option value="600">600</option>
                            <option value="700">700</option>
                        </select>
                    </label>
                    <label className="col-span-2 block">
                        <span className="mb-0.5 block text-[10px] text-stone-500">ارتفاع خط</span>
                        <input
                            type="text"
                            placeholder="1.7"
                            value={String(typo.line_height ?? '')}
                            onChange={(e) => update('line_height', e.target.value)}
                            className="w-full rounded border border-stone-300 px-1.5 py-1 text-xs"
                        />
                    </label>
                </div>
            </div>
        );
    }

    if (schema.type === 'dimensions') {
        const box = (typeof rawValue === 'object' && rawValue !== null ? rawValue : {}) as BoxValue;
        const unit = box.unit ?? 'px';
        const setSide = (side: keyof Pick<BoxValue, 'block_start' | 'inline_end' | 'block_end' | 'inline_start'>, val: string) => {
            const parsed = val === '' ? '' : Number(val);
            if (box.linked) {
                onChange(fieldKey, {
                    ...box,
                    block_start: parsed,
                    inline_end: parsed,
                    block_end: parsed,
                    inline_start: parsed,
                    unit,
                });
                return;
            }
            onChange(fieldKey, { ...box, [side]: parsed, unit });
        };

        return (
            <div className="space-y-1 text-xs">
                <div className="flex items-center justify-between">
                    <span className="font-medium text-stone-600">{label}</span>
                    <button
                        type="button"
                        onClick={() => onChange(fieldKey, { ...box, linked: !box.linked, unit })}
                        className={`cursor-pointer rounded px-1.5 py-0.5 text-[10px] ${box.linked ? 'bg-[#6658E8]/15 text-[#6658E8]' : 'text-stone-500 hover:bg-stone-100'}`}
                    >
                        {box.linked ? 'همگام' : 'جدا'}
                    </button>
                </div>
                <div className="grid grid-cols-4 gap-1">
                    {([
                        ['block_start', 'بالا'],
                        ['inline_end', 'پایان'],
                        ['block_end', 'پایین'],
                        ['inline_start', 'شروع'],
                    ] as const).map(([side, sideLabel]) => (
                        <label key={side} className="block">
                            <span className="mb-0.5 block text-center text-[10px] text-stone-500">{sideLabel}</span>
                            <input
                                type="number"
                                value={String(box[side] ?? '')}
                                onChange={(e) => setSide(side, e.target.value)}
                                className="w-full rounded border border-stone-300 px-1 py-1 text-center text-xs"
                            />
                        </label>
                    ))}
                </div>
            </div>
        );
    }

    if (schema.type === 'border') {
        const border = (typeof rawValue === 'object' && rawValue !== null ? rawValue : {}) as Record<string, unknown>;
        const update = (k: string, v: unknown) => onChange(fieldKey, { ...border, [k]: v });

        return (
            <div className="space-y-1.5 rounded border border-stone-200 p-2 text-xs">
                {labelHeader}
                <div className="grid grid-cols-2 gap-1.5">
                    <select
                        value={String(border.style ?? '')}
                        onChange={(e) => update('style', e.target.value)}
                        className="rounded border border-stone-300 px-1.5 py-1 text-xs"
                    >
                        <option value="">بدون کادر</option>
                        <option value="solid">خط پیوسته</option>
                        <option value="dashed">خط‌چین</option>
                        <option value="dotted">نقطه‌چین</option>
                    </select>
                    <input
                        type="number"
                        placeholder="ضخامت (px)"
                        value={String(border.width ?? '')}
                        onChange={(e) => update('width', e.target.value ? Number(e.target.value) : '')}
                        className="rounded border border-stone-300 px-1.5 py-1 text-xs"
                    />
                </div>
                <ColorTokenControl
                    label="رنگ کادر"
                    value={String(border.color ?? '')}
                    placeholder="#D5DCE6"
                    siteTokens={siteTokens}
                    onChange={(val) => update('color', val)}
                />
            </div>
        );
    }

    if (schema.type === 'background') {
        const bg = (typeof rawValue === 'object' && rawValue !== null ? rawValue : {}) as Record<string, unknown>;
        const update = (k: string, v: unknown) => onChange(fieldKey, { ...bg, [k]: v });

        return (
            <div className="space-y-1.5 rounded border border-stone-200 p-2 text-xs">
                {labelHeader}
                <select
                    value={String(bg.mode ?? 'classic')}
                    onChange={(e) => update('mode', e.target.value)}
                    className="w-full rounded border border-stone-300 px-1.5 py-1 text-xs"
                >
                    <option value="classic">کلاسیک (رنگ/تصویر)</option>
                    <option value="gradient">گرادیان</option>
                    <option value="video">ویدئو</option>
                </select>
                <ColorTokenControl
                    label="رنگ"
                    value={String(bg.color ?? '')}
                    placeholder="#FFFFFF"
                    siteTokens={siteTokens}
                    onChange={(val) => update('color', val)}
                />
            </div>
        );
    }

    if (schema.type === 'link') {
        const link = (typeof rawValue === 'object' && rawValue !== null
            ? (rawValue as Record<string, unknown>)
            : { url: typeof rawValue === 'string' ? rawValue : '' });
        const update = (k: string, v: unknown) => onChange(fieldKey, { ...link, [k]: v });

        return (
            <div className="space-y-1.5 rounded border border-stone-200 p-2 text-xs">
                <span className="flex items-center gap-1 font-medium text-stone-600">
                    <Link2 className="h-3 w-3" aria-hidden="true" />
                    {label}
                </span>
                <input
                    type="url"
                    dir="ltr"
                    placeholder="https://example.com"
                    value={String(link.url ?? '')}
                    onChange={(e) => update('url', e.target.value)}
                    className="w-full rounded border border-stone-300 px-2 py-1 text-xs"
                />
                <div className="flex gap-3 text-[11px] text-stone-600">
                    <label className="inline-flex items-center gap-1">
                        <input
                            type="checkbox"
                            checked={Boolean(link.new_tab)}
                            onChange={(e) => update('new_tab', e.target.checked)}
                        />
                        تب جدید
                    </label>
                    <label className="inline-flex items-center gap-1">
                        <input
                            type="checkbox"
                            checked={Boolean(link.nofollow)}
                            onChange={(e) => update('nofollow', e.target.checked)}
                        />
                        nofollow
                    </label>
                </div>
            </div>
        );
    }

    if (schema.type === 'gallery') {
        const textVal = Array.isArray(rawValue) ? rawValue.join('\n') : String(rawValue ?? '');
        return (
            <label className="block text-xs">
                {labelHeader}
                <textarea
                    rows={3}
                    dir="ltr"
                    value={textVal}
                    placeholder="هر خط یک آدرس تصویر"
                    onChange={(e) => onChange(fieldKey, e.target.value)}
                    className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px] focus:border-[#6658E8] focus:outline-none"
                />
            </label>
        );
    }

    if (schema.type === 'query') {
        const query = (typeof rawValue === 'object' && rawValue !== null ? rawValue : {}) as Record<string, unknown>;
        const update = (k: string, v: unknown) => onChange(fieldKey, { ...query, [k]: v });

        return (
            <div className="space-y-1.5 rounded border border-stone-200 p-2 text-xs">
                {labelHeader}
                <div className="grid grid-cols-2 gap-1.5">
                    <label className="block">
                        <span className="mb-0.5 block text-[10px] text-stone-500">منبع</span>
                        <input
                            type="text"
                            value={String(query.source ?? 'post')}
                            onChange={(e) => update('source', e.target.value)}
                            className="w-full rounded border border-stone-300 px-1.5 py-1 text-xs"
                        />
                    </label>
                    <label className="block">
                        <span className="mb-0.5 block text-[10px] text-stone-500">تعداد</span>
                        <input
                            type="number"
                            min={1}
                            max={100}
                            value={String(query.limit ?? 6)}
                            onChange={(e) => update('limit', Number(e.target.value))}
                            className="w-full rounded border border-stone-300 px-1.5 py-1 text-xs"
                        />
                    </label>
                </div>
            </div>
        );
    }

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
                {labelHeader}
                <textarea
                    rows={schema.type === 'richtext' ? 5 : 3}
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
                {labelHeader}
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
            {labelHeader}
            <input
                type={schema.type === 'number' || schema.type === 'responsive_number' ? 'number' : schema.type === 'url' ? 'url' : 'text'}
                value={String(rawValue ?? '')}
                placeholder={schema.placeholder}
                onChange={(e) =>
                    onChange(
                        fieldKey,
                        schema.type === 'number' || schema.type === 'responsive_number' ? Number(e.target.value) : e.target.value,
                    )
                }
                className="w-full rounded border border-stone-300 px-2 py-1 text-sm focus:border-[#6658E8] focus:outline-none"
            />
        </label>
    );
}
