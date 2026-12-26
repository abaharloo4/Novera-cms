import { ArrowDown, ArrowUp, Image as ImageIcon, Lock, Trash2 } from 'lucide-react';
import type { BlockMetadata, BuilderNode, SlotRegistration, StyleStateMode, ViewportMode } from '../../types';
import { ErrorBoundary } from '../ErrorBoundary';
import { BLOCK_TYPE_LABELS, SETTING_LABELS, VIEWPORT_LABELS } from './constants';

interface InspectorPanelProps {
    selectedNode: BuilderNode | null;
    selectedMeta?: BlockMetadata;
    viewport: ViewportMode;
    styleState: StyleStateMode;
    inspectorSlots: SlotRegistration[];
    readStyleValue: (prop: string) => string;
    onMoveNode: (id: string, dir: 'up' | 'down') => void;
    onRemoveNode: (id: string) => void;
    onUpdateSetting: (nodeId: string, key: string, value: unknown) => void;
    onUpdateStyle: (nodeId: string, prop: string, value: unknown) => void;
    onStyleStateChange: (state: StyleStateMode) => void;
    onOpenMedia: (key: string) => void;
}

export function InspectorPanel({
    selectedNode,
    selectedMeta,
    viewport,
    styleState,
    inspectorSlots,
    readStyleValue,
    onMoveNode,
    onRemoveNode,
    onUpdateSetting,
    onUpdateStyle,
    onStyleStateChange,
    onOpenMedia,
}: InspectorPanelProps) {
    return (
        <aside className="flex w-76 flex-col border-s border-stone-200 bg-white p-3">
            <h2 className="mb-3 text-sm font-semibold text-stone-700">تنظیمات بلوک</h2>
            {selectedNode ? (
                <div className="space-y-3 overflow-y-auto">
                    <div className="flex items-center justify-between rounded bg-stone-50 px-2.5 py-1.5 text-xs">
                        <span className="font-semibold">
                            {selectedMeta?.label ?? BLOCK_TYPE_LABELS[selectedNode.type] ?? selectedNode.type}
                        </span>
                        <div className="flex items-center gap-1">
                            <button
                                type="button"
                                onClick={() => onMoveNode(selectedNode.id, 'up')}
                                aria-label="انتقال به بالا"
                                className="cursor-pointer rounded p-1 hover:bg-stone-200"
                            >
                                <ArrowUp className="h-3.5 w-3.5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                onClick={() => onMoveNode(selectedNode.id, 'down')}
                                aria-label="انتقال به پایین"
                                className="cursor-pointer rounded p-1 hover:bg-stone-200"
                            >
                                <ArrowDown className="h-3.5 w-3.5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                onClick={() => onRemoveNode(selectedNode.id)}
                                aria-label="حذف"
                                className="cursor-pointer rounded p-1 text-red-600 hover:bg-red-50"
                            >
                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>

                    {selectedMeta &&
                        Object.entries(selectedMeta.settings_schema).map(([key, schema]) => (
                            <div key={key} className="text-xs">
                                <span className="mb-1 block text-stone-600">{SETTING_LABELS[key] ?? key}</span>
                                {schema.type === 'textarea' || schema.type === 'richtext' ? (
                                    <textarea
                                        rows={3}
                                        value={String(selectedNode.settings?.[key] ?? '')}
                                        onChange={(e) => onUpdateSetting(selectedNode.id, key, e.target.value)}
                                        className="w-full rounded border border-stone-300 px-2 py-1 text-sm focus:border-[#6658E8] focus:outline-none"
                                    />
                                ) : schema.type === 'toggle' || schema.type === 'boolean' ? (
                                    <label className="inline-flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            checked={Boolean(selectedNode.settings?.[key])}
                                            onChange={(e) => onUpdateSetting(selectedNode.id, key, e.target.checked)}
                                            className="rounded border-stone-300 text-[#6658E8]"
                                        />
                                        <span>فعال</span>
                                    </label>
                                ) : schema.type === 'media' ? (
                                    <div className="flex gap-1">
                                        <input
                                            type="text"
                                            value={String(selectedNode.settings?.[key] ?? '')}
                                            onChange={(e) => onUpdateSetting(selectedNode.id, key, e.target.value)}
                                            className="flex-1 rounded border border-stone-300 px-2 py-1 text-sm"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => onOpenMedia(key)}
                                            className="inline-flex cursor-pointer items-center gap-1 rounded border border-stone-300 px-2 py-1 text-xs hover:bg-stone-100"
                                        >
                                            <ImageIcon className="h-3.5 w-3.5" aria-hidden="true" />
                                            انتخاب
                                        </button>
                                    </div>
                                ) : (
                                    <input
                                        type={schema.type === 'number' ? 'number' : schema.type === 'url' ? 'url' : 'text'}
                                        value={String(selectedNode.settings?.[key] ?? '')}
                                        onChange={(e) =>
                                            onUpdateSetting(
                                                selectedNode.id,
                                                key,
                                                schema.type === 'number' ? Number(e.target.value) : e.target.value,
                                            )
                                        }
                                        className="w-full rounded border border-stone-300 px-2 py-1 text-sm focus:border-[#6658E8] focus:outline-none"
                                    />
                                )}
                            </div>
                        ))}

                    <div className="border-t border-stone-200 pt-3">
                        <div className="mb-2 flex items-center justify-between">
                            <h3 className="text-xs font-semibold text-stone-600">استایل ({VIEWPORT_LABELS[viewport]})</h3>
                            <div className="flex gap-1 rounded bg-stone-100 p-0.5 text-[11px]">
                                <button
                                    type="button"
                                    onClick={() => onStyleStateChange('normal')}
                                    className={`cursor-pointer rounded px-1.5 py-0.5 ${
                                        styleState === 'normal' ? 'bg-white font-semibold' : ''
                                    }`}
                                >
                                    عادی
                                </button>
                                <button
                                    type="button"
                                    onClick={() => onStyleStateChange('hover')}
                                    className={`cursor-pointer rounded px-1.5 py-0.5 ${
                                        styleState === 'hover' ? 'bg-white font-semibold' : ''
                                    }`}
                                >
                                    هاور
                                </button>
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-2 text-xs">
                            <label className="block">
                                <span className="mb-1 block text-stone-500">پس‌زمینه</span>
                                <input
                                    type="text"
                                    placeholder="#ffffff"
                                    value={readStyleValue('background')}
                                    onChange={(e) => onUpdateStyle(selectedNode.id, 'background', e.target.value)}
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-stone-500">رنگ متن</span>
                                <input
                                    type="text"
                                    placeholder="#111521"
                                    value={readStyleValue('color')}
                                    onChange={(e) => onUpdateStyle(selectedNode.id, 'color', e.target.value)}
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-stone-500">فاصله عمودی (px)</span>
                                <input
                                    type="number"
                                    value={readStyleValue('padding_block')}
                                    onChange={(e) =>
                                        onUpdateStyle(
                                            selectedNode.id,
                                            'padding_block',
                                            e.target.value ? Number(e.target.value) : '',
                                        )
                                    }
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-stone-500">فاصله افقی (px)</span>
                                <input
                                    type="number"
                                    value={readStyleValue('padding_inline')}
                                    onChange={(e) =>
                                        onUpdateStyle(
                                            selectedNode.id,
                                            'padding_inline',
                                            e.target.value ? Number(e.target.value) : '',
                                        )
                                    }
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-stone-500">اندازه فونت (px)</span>
                                <input
                                    type="number"
                                    value={readStyleValue('font_size')}
                                    onChange={(e) =>
                                        onUpdateStyle(
                                            selectedNode.id,
                                            'font_size',
                                            e.target.value ? Number(e.target.value) : '',
                                        )
                                    }
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-stone-500">گردی گوشه (px)</span>
                                <input
                                    type="number"
                                    value={readStyleValue('border_radius')}
                                    onChange={(e) =>
                                        onUpdateStyle(
                                            selectedNode.id,
                                            'border_radius',
                                            e.target.value ? Number(e.target.value) : '',
                                        )
                                    }
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                />
                            </label>
                            <label className="col-span-2 block">
                                <span className="mb-1 block text-stone-500">تراز متن</span>
                                <select
                                    value={readStyleValue('text_align')}
                                    onChange={(e) => onUpdateStyle(selectedNode.id, 'text_align', e.target.value)}
                                    className="w-full rounded border border-stone-300 px-2 py-1"
                                >
                                    <option value="">پیش‌فرض</option>
                                    <option value="start">ابتدا (RTL/LTR)</option>
                                    <option value="center">وسط</option>
                                    <option value="end">انتها</option>
                                </select>
                            </label>
                        </div>
                    </div>

                    {inspectorSlots.length > 0 ? (
                        inspectorSlots.map((slot) => {
                            const SlotComp = slot.component;
                            return (
                                <ErrorBoundary key={slot.id} label={slot.source}>
                                    <SlotComp node={selectedNode} />
                                </ErrorBoundary>
                            );
                        })
                    ) : (
                        <div className="rounded-lg border border-dashed border-amber-300 bg-amber-50/70 p-2.5 text-xs text-amber-900">
                            <div className="flex items-center gap-1 font-semibold">
                                <Lock className="h-3.5 w-3.5" aria-hidden="true" />
                                امکانات صفحه‌ساز پرو
                            </div>
                            <p className="mt-1 text-[11px] text-amber-800">
                                برچسب‌های پویا، شروط نمایش و قالب‌ساز با فعال‌سازی افزونه «صفحه‌ساز پرو» در دسترس قرار
                                می‌گیرند.
                            </p>
                        </div>
                    )}
                </div>
            ) : (
                <p className="text-xs text-stone-500">یک بلوک را روی صفحه انتخاب کنید.</p>
            )}
        </aside>
    );
}
