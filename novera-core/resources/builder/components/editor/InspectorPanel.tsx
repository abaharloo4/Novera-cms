import { useEffect, useState } from 'react';
import {
    ArrowDown,
    ArrowUp,
    ClipboardPaste,
    Copy,
    CopyPlus,
    Eye,
    EyeOff,
    Lock,
    Trash2,
    Unlock,
} from 'lucide-react';
import type {
    BlockMetadata,
    BuilderNode,
    EditorMode,
    InspectorTabMode,
    SlotRegistration,
    StyleStateMode,
    ViewportMode,
} from '../../types';
import { ErrorBoundary } from '../ErrorBoundary';
import { Tooltip } from './Tooltip';
import { BLOCK_TYPE_LABELS, VIEWPORT_LABELS } from './constants';
import { AccordionSection } from './controls/AccordionSection';
import { ColorTokenControl } from './controls/ColorTokenControl';
import { ControlRenderer } from './controls/ControlRenderer';
import { getEditorModeCapabilities, groupFieldsByTabAndSection } from './controls/controlUtils';
import { DimensionsControl } from './controls/DimensionsControl';

interface InspectorPanelProps {
    selectedNode: BuilderNode | null;
    selectedMeta?: BlockMetadata;
    editorMode: EditorMode;
    viewport: ViewportMode;
    styleState: StyleStateMode;
    inspectorSlots: SlotRegistration[];
    hasStyleClipboard: boolean;
    siteTokens?: Record<string, string>;
    readStyleValue: (prop: string) => string;
    onMoveNode: (id: string, dir: 'up' | 'down') => void;
    onDuplicateNode: (id: string) => void;
    onCopyStyle: (id: string) => void;
    onPasteStyle: (id: string) => void;
    onToggleLock: (id: string) => void;
    onToggleHidden: (id: string) => void;
    onRenameNode: (id: string, label: string) => void;
    onUpdateBreakpointVisibility: (id: string, vp: ViewportMode, visible: boolean) => void;
    onUpdateCustomMeta: (id: string, key: string, value: unknown) => void;
    onRemoveNode: (id: string) => void;
    onUpdateSetting: (nodeId: string, key: string, value: unknown) => void;
    onUpdateStyle: (nodeId: string, prop: string, value: unknown) => void;
    onStyleStateChange: (state: StyleStateMode) => void;
    onOpenMedia: (key: string) => void;
}

const STATE_LABELS: Record<StyleStateMode, string> = {
    normal: 'عادی',
    hover: 'هاور',
    active: 'فعال',
    focus: 'فوکوس',
};

export function InspectorPanel({
    selectedNode,
    selectedMeta,
    editorMode,
    viewport,
    styleState,
    inspectorSlots,
    hasStyleClipboard,
    siteTokens = {},
    readStyleValue,
    onMoveNode,
    onDuplicateNode,
    onCopyStyle,
    onPasteStyle,
    onToggleLock,
    onToggleHidden,
    onRenameNode,
    onUpdateBreakpointVisibility,
    onUpdateCustomMeta,
    onRemoveNode,
    onUpdateSetting,
    onUpdateStyle,
    onStyleStateChange,
    onOpenMedia,
}: InspectorPanelProps) {
    const [activeTab, setActiveTab] = useState<InspectorTabMode>('content');
    const caps = getEditorModeCapabilities(editorMode);

    useEffect(() => {
        if (!caps.showAdvancedTab && activeTab === 'advanced') {
            setActiveTab('content');
        }
        if (!caps.showPseudoStates && styleState !== 'normal') {
            onStyleStateChange('normal');
        }
    }, [caps.showAdvancedTab, caps.showPseudoStates, activeTab, styleState, onStyleStateChange]);

    const visibility = selectedNode?.visibility ?? { desktop: true, tablet: true, mobile: true };
    const nodeMeta = (selectedNode?.meta ?? {}) as Record<string, unknown>;
    const tabs: Array<{ id: InspectorTabMode; label: string }> = caps.showAdvancedTab
        ? [
              { id: 'content', label: 'محتوا' },
              { id: 'style', label: 'استایل' },
              { id: 'advanced', label: 'پیشرفته' },
          ]
        : [
              { id: 'content', label: 'محتوا' },
              { id: 'style', label: 'ظاهر ساده' },
          ];

    const widgetControls = selectedMeta?.controls ?? selectedMeta?.settings_schema ?? {};
    const groupedContentSettings = selectedMeta ? groupFieldsByTabAndSection(widgetControls, 'content') : {};
    const groupedStyleControls = selectedMeta ? groupFieldsByTabAndSection(widgetControls, 'style') : {};

    return (
        <aside className="flex w-80 flex-col border-s border-stone-200 bg-white">
            <div className="border-b border-stone-200 px-3 py-2.5">
                <div className="flex items-center justify-between gap-2">
                    <h2 className="truncate text-xs font-bold text-[#111521]">
                        {selectedNode
                            ? selectedNode.label || selectedMeta?.label || BLOCK_TYPE_LABELS[selectedNode.type] || selectedNode.type
                            : 'تنظیمات بلوک'}
                    </h2>
                    {selectedNode && (
                        <div className="flex items-center gap-0.5">
                            <Tooltip label="انتقال به بالا">
                                <button type="button" onClick={() => onMoveNode(selectedNode.id, 'up')} aria-label="انتقال به بالا" className="cursor-pointer rounded p-1 hover:bg-stone-100">
                                    <ArrowUp className="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                            </Tooltip>
                            <Tooltip label="انتقال به پایین">
                                <button type="button" onClick={() => onMoveNode(selectedNode.id, 'down')} aria-label="انتقال به پایین" className="cursor-pointer rounded p-1 hover:bg-stone-100">
                                    <ArrowDown className="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                            </Tooltip>
                            <Tooltip label="تکثیر بلوک" shortcut="Ctrl+D">
                                <button type="button" onClick={() => onDuplicateNode(selectedNode.id)} aria-label="تکثیر" className="cursor-pointer rounded p-1 hover:bg-stone-100">
                                    <CopyPlus className="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                            </Tooltip>
                            {caps.showAdvancedTab && (
                                <>
                                    <Tooltip label="کپی استایل" shortcut="Ctrl+Shift+C">
                                        <button type="button" onClick={() => onCopyStyle(selectedNode.id)} aria-label="کپی استایل" className="cursor-pointer rounded p-1 hover:bg-stone-100">
                                            <Copy className="h-3.5 w-3.5" aria-hidden="true" />
                                        </button>
                                    </Tooltip>
                                    <Tooltip label="پیست استایل" shortcut="Ctrl+Shift+V">
                                        <button
                                            type="button"
                                            disabled={!hasStyleClipboard}
                                            onClick={() => onPasteStyle(selectedNode.id)}
                                            aria-label="پیست استایل"
                                            className="cursor-pointer rounded p-1 hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            <ClipboardPaste className="h-3.5 w-3.5" aria-hidden="true" />
                                        </button>
                                    </Tooltip>
                                </>
                            )}
                            <Tooltip label="حذف بلوک" shortcut="Del">
                                <button type="button" onClick={() => onRemoveNode(selectedNode.id)} aria-label="حذف" className="cursor-pointer rounded p-1 text-red-600 hover:bg-red-50">
                                    <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                            </Tooltip>
                        </div>
                    )}
                </div>

                {selectedNode && (
                    <div
                        className={`mt-2 grid rounded bg-stone-100 p-0.5 text-xs ${tabs.length === 3 ? 'grid-cols-3' : 'grid-cols-2'}`}
                        role="tablist"
                        aria-label="تب‌های اینسپکتور"
                    >
                        {tabs.map((tab) => (
                            <button
                                key={tab.id}
                                type="button"
                                role="tab"
                                aria-selected={activeTab === tab.id}
                                onClick={() => setActiveTab(tab.id)}
                                className={`cursor-pointer rounded py-1.5 font-medium transition-colors ${
                                    activeTab === tab.id ? 'bg-white text-[#6658E8] shadow-xs' : 'text-stone-600 hover:text-[#111521]'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>
                )}
            </div>

            <div className="min-h-0 flex-1 overflow-y-auto px-3 py-2">
                {!selectedNode ? (
                    <p className="py-4 text-xs text-stone-500">یک بلوک را روی بوم یا از تب لایه‌ها انتخاب کنید.</p>
                ) : activeTab === 'content' ? (
                    <div>
                        {Object.entries(groupedContentSettings).map(([sectionName, entries]) => (
                            <AccordionSection key={sectionName} title={sectionName} defaultOpen>
                                {entries.map(([key, schema]) => (
                                    <ControlRenderer
                                        key={key}
                                        fieldKey={key}
                                        schema={schema}
                                        settings={selectedNode.settings ?? {}}
                                        siteTokens={siteTokens}
                                        onChange={(k, v) => onUpdateSetting(selectedNode.id, k, v)}
                                        onOpenMedia={onOpenMedia}
                                    />
                                ))}
                            </AccordionSection>
                        ))}

                        {caps.showAdvancedTab && inspectorSlots.length > 0 ? (
                            <div className="pt-2">
                                {inspectorSlots.map((slot) => {
                                    const SlotComp = slot.component;
                                    return (
                                        <ErrorBoundary key={slot.id} label={slot.source}>
                                            <SlotComp node={selectedNode} />
                                        </ErrorBoundary>
                                    );
                                })}
                            </div>
                        ) : caps.showAdvancedTab ? (
                            <div className="mt-3 rounded border border-dashed border-amber-300 bg-amber-50/70 p-2.5 text-xs text-amber-900">
                                <div className="flex items-center gap-1 font-semibold">
                                    <Lock className="h-3.5 w-3.5" aria-hidden="true" />
                                    امکانات صفحه‌ساز پرو
                                </div>
                                <p className="mt-1 text-[11px] text-amber-800">
                                    برچسب‌های پویا، شروط نمایش و قالب‌ساز با فعال‌سازی افزونه «صفحه‌ساز پرو» فعال می‌شوند.
                                </p>
                            </div>
                        ) : (
                            <p className="mt-3 rounded bg-stone-50 p-2 text-[11px] text-stone-500">
                                برای دسترسی به تنظیمات CSS، انیمیشن، هاور و نمایش ریسپانسیو، حالت «پیشرفته» را از نوار بالا فعال کنید.
                            </p>
                        )}
                    </div>
                ) : activeTab === 'style' ? (
                    <div>
                        <div className="flex items-center justify-between border-b border-stone-200 py-2">
                            <span className="text-[11px] font-semibold text-stone-600">نمایش: {VIEWPORT_LABELS[viewport]}</span>
                            {caps.showPseudoStates && (
                                <div className="flex gap-0.5 rounded bg-stone-100 p-0.5 text-[10px]">
                                    {(['normal', 'hover', 'active', 'focus'] as const).map((st) => (
                                        <button
                                            key={st}
                                            type="button"
                                            onClick={() => onStyleStateChange(st)}
                                            className={`cursor-pointer rounded px-1.5 py-0.5 ${
                                                styleState === st ? 'bg-white font-semibold text-[#6658E8]' : 'text-stone-600'
                                            }`}
                                        >
                                            {STATE_LABELS[st]}
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>

                        {Object.entries(groupedStyleControls).map(([sectionName, entries]) => (
                            <AccordionSection key={`widget-style-${sectionName}`} title={sectionName} defaultOpen>
                                {entries.map(([key, schema]) => (
                                    <ControlRenderer
                                        key={key}
                                        fieldKey={key}
                                        schema={schema}
                                        settings={selectedNode.settings ?? {}}
                                        siteTokens={siteTokens}
                                        onChange={(k, v) => onUpdateSetting(selectedNode.id, k, v)}
                                        onOpenMedia={onOpenMedia}
                                    />
                                ))}
                            </AccordionSection>
                        ))}

                        <AccordionSection title="رنگ و پس‌زمینه" defaultOpen>
                            <ColorTokenControl
                                label="رنگ پس‌زمینه"
                                value={readStyleValue('background')}
                                placeholder="#FFFFFF"
                                siteTokens={siteTokens}
                                onChange={(val) => onUpdateStyle(selectedNode.id, 'background', val)}
                            />
                            <ColorTokenControl
                                label="رنگ متن"
                                value={readStyleValue('color')}
                                placeholder="#111521"
                                siteTokens={siteTokens}
                                onChange={(val) => onUpdateStyle(selectedNode.id, 'color', val)}
                            />
                            {caps.showAdvancedTab && (
                                <>
                                    <label className="block text-xs">
                                        <span className="mb-1 block text-stone-500">گرادیان پس‌زمینه</span>
                                        <input
                                            type="text"
                                            placeholder="linear-gradient(135deg, #111521, #252C3A)"
                                            value={readStyleValue('background_gradient')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'background_gradient', e.target.value)}
                                            className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px]"
                                        />
                                    </label>
                                    <label className="block text-xs">
                                        <span className="mb-1 block text-stone-500">مدت انتقال (transition)</span>
                                        <input
                                            type="text"
                                            placeholder="all 200ms ease"
                                            value={readStyleValue('transition')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'transition', e.target.value)}
                                            className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px]"
                                        />
                                    </label>
                                </>
                            )}
                        </AccordionSection>

                        <AccordionSection title="تایپوگرافی" defaultOpen>
                            <div className="grid grid-cols-2 gap-2 text-xs">
                                <label className="block">
                                    <span className="mb-1 block text-stone-500">اندازه فونت (px)</span>
                                    <input
                                        type="number"
                                        value={readStyleValue('font_size')}
                                        onChange={(e) => onUpdateStyle(selectedNode.id, 'font_size', e.target.value ? Number(e.target.value) : '')}
                                        className="w-full rounded border border-stone-300 px-2 py-1"
                                    />
                                </label>
                                <label className="block">
                                    <span className="mb-1 block text-stone-500">تراز متن</span>
                                    <select
                                        value={readStyleValue('text_align')}
                                        onChange={(e) => onUpdateStyle(selectedNode.id, 'text_align', e.target.value)}
                                        className="w-full rounded border border-stone-300 px-2 py-1"
                                    >
                                        <option value="">پیش‌فرض</option>
                                        <option value="start">ابتدا</option>
                                        <option value="center">وسط</option>
                                        <option value="end">انتها</option>
                                    </select>
                                </label>
                                {caps.showAdvancedTab && (
                                    <>
                                        <label className="block">
                                            <span className="mb-1 block text-stone-500">وزن فونت</span>
                                            <select
                                                value={readStyleValue('font_weight')}
                                                onChange={(e) => onUpdateStyle(selectedNode.id, 'font_weight', e.target.value)}
                                                className="w-full rounded border border-stone-300 px-2 py-1"
                                            >
                                                <option value="">پیش‌فرض</option>
                                                <option value="400">معمولی (400)</option>
                                                <option value="500">متوسط (500)</option>
                                                <option value="600">نیمه‌ضخیم (600)</option>
                                                <option value="700">ضخیم (700)</option>
                                            </select>
                                        </label>
                                        <label className="block">
                                            <span className="mb-1 block text-stone-500">ارتفاع خط</span>
                                            <input
                                                type="text"
                                                placeholder="1.7"
                                                value={readStyleValue('line_height')}
                                                onChange={(e) => onUpdateStyle(selectedNode.id, 'line_height', e.target.value)}
                                                className="w-full rounded border border-stone-300 px-2 py-1"
                                            />
                                        </label>
                                    </>
                                )}
                            </div>
                        </AccordionSection>

                        <AccordionSection title="کادر و گوشه‌ها" defaultOpen={!caps.showAdvancedTab}>
                            <div className="grid grid-cols-2 gap-2 text-xs">
                                <label className="block">
                                    <span className="mb-1 block text-stone-500">گردی گوشه (px)</span>
                                    <input
                                        type="number"
                                        value={readStyleValue('border_radius')}
                                        onChange={(e) => onUpdateStyle(selectedNode.id, 'border_radius', e.target.value ? Number(e.target.value) : '')}
                                        className="w-full rounded border border-stone-300 px-2 py-1"
                                    />
                                </label>
                                {caps.showAdvancedTab && (
                                    <>
                                        <label className="block">
                                            <span className="mb-1 block text-stone-500">نوع کادر</span>
                                            <select
                                                value={readStyleValue('border_style')}
                                                onChange={(e) => onUpdateStyle(selectedNode.id, 'border_style', e.target.value)}
                                                className="w-full rounded border border-stone-300 px-2 py-1"
                                            >
                                                <option value="">بدون کادر</option>
                                                <option value="solid">خط پیوسته</option>
                                                <option value="dashed">خط‌چین</option>
                                                <option value="dotted">نقطه‌چین</option>
                                            </select>
                                        </label>
                                        <label className="block">
                                            <span className="mb-1 block text-stone-500">ضخامت کادر (px)</span>
                                            <input
                                                type="number"
                                                value={readStyleValue('border_width')}
                                                onChange={(e) => onUpdateStyle(selectedNode.id, 'border_width', e.target.value ? Number(e.target.value) : '')}
                                                className="w-full rounded border border-stone-300 px-2 py-1"
                                            />
                                        </label>
                                        <div className="col-span-2">
                                            <ColorTokenControl
                                                label="رنگ کادر"
                                                value={readStyleValue('border_color')}
                                                placeholder="#D5DCE6"
                                                siteTokens={siteTokens}
                                                onChange={(val) => onUpdateStyle(selectedNode.id, 'border_color', val)}
                                            />
                                        </div>
                                        <label className="col-span-2 block">
                                            <span className="mb-1 block text-stone-500">سایه (box-shadow)</span>
                                            <input
                                                type="text"
                                                placeholder="0 8px 24px rgba(17,21,33,0.12)"
                                                value={readStyleValue('box_shadow')}
                                                onChange={(e) => onUpdateStyle(selectedNode.id, 'box_shadow', e.target.value)}
                                                className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px]"
                                            />
                                        </label>
                                    </>
                                )}
                            </div>
                        </AccordionSection>

                        {!caps.showFourSidedDimensions && (
                            <AccordionSection title="فاصله ساده" defaultOpen={false}>
                                <div className="grid grid-cols-2 gap-2 text-xs">
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">فاصله عمودی (px)</span>
                                        <input
                                            type="number"
                                            value={readStyleValue('padding_block')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'padding_block', e.target.value ? Number(e.target.value) : '')}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">فاصله افقی (px)</span>
                                        <input
                                            type="number"
                                            value={readStyleValue('padding_inline')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'padding_inline', e.target.value ? Number(e.target.value) : '')}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                </div>
                            </AccordionSection>
                        )}

                        {caps.showFlexGridAdvanced && (
                            <AccordionSection title="چیدمان Flex / Grid" defaultOpen={false}>
                                <div className="grid grid-cols-2 gap-2 text-xs">
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">جهت</span>
                                        <select
                                            value={readStyleValue('flex_direction')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'flex_direction', e.target.value)}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        >
                                            <option value="">پیش‌فرض</option>
                                            <option value="row">افقی (Row)</option>
                                            <option value="column">عمودی (Column)</option>
                                        </select>
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">تراز اصلی</span>
                                        <select
                                            value={readStyleValue('justify_content')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'justify_content', e.target.value)}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        >
                                            <option value="">پیش‌فرض</option>
                                            <option value="flex-start">شروع</option>
                                            <option value="center">وسط</option>
                                            <option value="space-between">پخش مساوی</option>
                                            <option value="flex-end">پایان</option>
                                        </select>
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">تراز عمودی</span>
                                        <select
                                            value={readStyleValue('align_items')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'align_items', e.target.value)}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        >
                                            <option value="">پیش‌فرض</option>
                                            <option value="stretch">کشیده</option>
                                            <option value="flex-start">شروع</option>
                                            <option value="center">وسط</option>
                                            <option value="flex-end">پایان</option>
                                        </select>
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">فاصله (gap px)</span>
                                        <input
                                            type="number"
                                            value={readStyleValue('gap')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'gap', e.target.value ? Number(e.target.value) : '')}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                </div>
                            </AccordionSection>
                        )}
                    </div>
                ) : (
                    <div>
                        <AccordionSection title="فاصله‌گذاری ۴طرفه" defaultOpen>
                            <DimensionsControl
                                label="فاصله داخلی (Padding)"
                                prefix="padding"
                                readValue={readStyleValue}
                                onChange={(prop, val) => onUpdateStyle(selectedNode.id, prop, val)}
                            />
                            <DimensionsControl
                                label="فاصله بیرونی (Margin)"
                                prefix="margin"
                                readValue={readStyleValue}
                                onChange={(prop, val) => onUpdateStyle(selectedNode.id, prop, val)}
                            />
                        </AccordionSection>

                        {caps.showPositionAndZIndex && (
                            <AccordionSection title="موقعیت و لایه" defaultOpen={false}>
                                <div className="grid grid-cols-2 gap-2 text-xs">
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">موقعیت (Position)</span>
                                        <select
                                            value={readStyleValue('position')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'position', e.target.value)}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        >
                                            <option value="">پیش‌فرض (Static)</option>
                                            <option value="relative">Relative</option>
                                            <option value="sticky">Sticky</option>
                                        </select>
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">Z-Index</span>
                                        <input
                                            type="number"
                                            value={readStyleValue('z_index')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'z_index', e.target.value ? Number(e.target.value) : '')}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">Flex Order</span>
                                        <input
                                            type="number"
                                            value={readStyleValue('order')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'order', e.target.value ? Number(e.target.value) : '')}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">شفافیت (Opacity)</span>
                                        <input
                                            type="text"
                                            placeholder="1"
                                            value={readStyleValue('opacity')}
                                            onChange={(e) => onUpdateStyle(selectedNode.id, 'opacity', e.target.value)}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                </div>
                            </AccordionSection>
                        )}

                        <AccordionSection title="نام، قفل و نمایش ریسپانسیو" defaultOpen>
                            <label className="block text-xs">
                                <span className="mb-1 block font-medium text-stone-600">نام لایه (Navigator)</span>
                                <input
                                    type="text"
                                    value={selectedNode.label ?? ''}
                                    placeholder={BLOCK_TYPE_LABELS[selectedNode.type] ?? selectedNode.type}
                                    onChange={(e) => onRenameNode(selectedNode.id, e.target.value)}
                                    className="w-full rounded border border-stone-300 px-2 py-1 text-sm focus:border-[#6658E8] focus:outline-none"
                                />
                            </label>
                            <div className="flex gap-1.5 text-xs">
                                <button
                                    type="button"
                                    onClick={() => onToggleLock(selectedNode.id)}
                                    className={`inline-flex flex-1 cursor-pointer items-center justify-center gap-1 rounded border px-2 py-1.5 ${
                                        selectedNode.locked ? 'border-[#6658E8] bg-[#6658E8]/10 text-[#6658E8]' : 'border-stone-300 hover:bg-stone-50'
                                    }`}
                                >
                                    {selectedNode.locked ? <Lock className="h-3.5 w-3.5" aria-hidden="true" /> : <Unlock className="h-3.5 w-3.5" aria-hidden="true" />}
                                    {selectedNode.locked ? 'قفل‌شده' : 'قفل'}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => onToggleHidden(selectedNode.id)}
                                    className={`inline-flex flex-1 cursor-pointer items-center justify-center gap-1 rounded border px-2 py-1.5 ${
                                        selectedNode.hidden ? 'border-amber-400 bg-amber-50 text-amber-800' : 'border-stone-300 hover:bg-stone-50'
                                    }`}
                                >
                                    {selectedNode.hidden ? <EyeOff className="h-3.5 w-3.5" aria-hidden="true" /> : <Eye className="h-3.5 w-3.5" aria-hidden="true" />}
                                    {selectedNode.hidden ? 'مخفی' : 'نمایش'}
                                </button>
                            </div>
                            <div className="grid grid-cols-3 gap-1 text-xs">
                                {(['desktop', 'tablet', 'mobile'] as const).map((vp) => (
                                    <label key={vp} className="flex cursor-pointer items-center gap-1 rounded border border-stone-200 px-1.5 py-1">
                                        <input
                                            type="checkbox"
                                            checked={visibility[vp] !== false}
                                            onChange={(e) => onUpdateBreakpointVisibility(selectedNode.id, vp, e.target.checked)}
                                            className="rounded border-stone-300 text-[#6658E8]"
                                        />
                                        <span className="text-[11px]">{VIEWPORT_LABELS[vp]}</span>
                                    </label>
                                ))}
                            </div>
                        </AccordionSection>

                        {caps.showCustomCssAndId && (
                            <AccordionSection title="شناسه و CSS سفارشی" defaultOpen={false}>
                                <label className="block text-xs">
                                    <span className="mb-1 block text-stone-500">CSS ID</span>
                                    <input
                                        type="text"
                                        value={String(nodeMeta.custom_css_id ?? '')}
                                        onChange={(e) => onUpdateCustomMeta(selectedNode.id, 'custom_css_id', e.target.value)}
                                        className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px]"
                                    />
                                </label>
                                <label className="block text-xs">
                                    <span className="mb-1 block text-stone-500">CSS Classes</span>
                                    <input
                                        type="text"
                                        value={String(nodeMeta.custom_classes ?? '')}
                                        onChange={(e) => onUpdateCustomMeta(selectedNode.id, 'custom_classes', e.target.value)}
                                        className="w-full rounded border border-stone-300 px-2 py-1 font-mono text-[11px]"
                                    />
                                </label>
                            </AccordionSection>
                        )}
                    </div>
                )}
            </div>
        </aside>
    );
}
