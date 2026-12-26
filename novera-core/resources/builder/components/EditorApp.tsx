import { useEffect, useMemo, useRef, useState } from 'react';
import {
    Monitor,
    Smartphone,
    Tablet,
    Undo2,
    Redo2,
    Plus,
    Trash2,
    UploadCloud,
    ArrowUp,
    ArrowDown,
    Layers,
    Palette,
    Image as ImageIcon,
    X,
    Lock,
} from 'lucide-react';
import { findNodeById, useBuilderStore } from '../store/useBuilderStore';
import type { BlockMetadata, BridgeMessage, BuilderNode, NoveraBuilderSDK, ViewportMode } from '../types';
import { ErrorBoundary } from './ErrorBoundary';
import { MediaPickerModal } from './MediaPickerModal';

interface EditorAppProps {
    documentTitle: string;
    blocks: BlockMetadata[];
    sdk: NoveraBuilderSDK;
    previewUrl?: string;
    mediaListUrl?: string;
    mediaUploadUrl?: string;
    csrfToken?: string;
    onSaveDraft?: (isAutosave?: boolean) => Promise<void>;
    onPublish?: () => Promise<void>;
}

const VIEWPORT_WIDTHS: Record<ViewportMode, string> = {
    desktop: '100%',
    tablet: '768px',
    mobile: '390px',
};

const VIEWPORT_LABELS: Record<ViewportMode, string> = {
    desktop: 'دسکتاپ',
    tablet: 'تبلت',
    mobile: 'موبایل',
};

const SETTING_LABELS: Record<string, string> = {
    tag: 'تگ HTML',
    layout: 'نوع چیدمان',
    columns: 'تعداد ستون',
    gap: 'فاصله ستون‌ها (px)',
    text: 'متن',
    level: 'سطح تیتر (۱ تا ۶)',
    html: 'محتوای HTML',
    src: 'نشانی تصویر',
    alt: 'متن جایگزین تصویر',
    label: 'متن دکمه',
    url: 'نشانی لینک',
    target: 'نحوه باز شدن',
    height: 'ارتفاع (پیکسل)',
    symbol: 'نماد / آیکون',
    size: 'اندازه (پیکسل)',
    items: 'آیتم‌ها (هر خط یک مورد)',
    icon: 'آیکون لیست',
    images: 'آدرس تصاویر (هر خط یک لینک)',
    address: 'آدرس روی نقشه',
    lat: 'عرض جغرافیایی',
    lng: 'طول جغرافیایی',
    enamad_url: 'لینک اینماد',
    samandehi_url: 'لینک ساماندهی',
    poster: 'تصویر کاور ویدئو',
    post_type: 'نوع محتوا',
    limit: 'تعداد نمایش',
    slides: 'اسلایدها (عنوان|توضیح)',
    autoplay: 'زمان تعویض خودکار (ms)',
    title: 'عنوان',
    price: 'قیمت',
    features: 'ویژگی‌ها (هر خط یک مورد)',
    quote: 'متن دیدگاه',
    author: 'نام نویسنده',
    submit_label: 'متن دکمه ارسال',
    target_date: 'تاریخ هدف (YYYY-MM-DD)',
};

const PRO_SHOWCASE_BLOCKS: Array<{ type: string; label: string }> = [
    { type: 'pro.posts_grid', label: 'شبکه نوشته‌های پویا' },
    { type: 'pro.slider', label: 'اسلایدر حرفه‌ای' },
    { type: 'pro.pricing_table', label: 'جدول تعرفه‌ها' },
    { type: 'pro.testimonial', label: 'نظرات مشتریان' },
    { type: 'pro.form', label: 'فرم‌ساز پیشرفته' },
    { type: 'pro.countdown', label: 'شمارش معکوس' },
    { type: 'pro.gallery', label: 'گالری تصاویر پیشرفته' },
    { type: 'pro.accordion', label: 'آکاردئون سوالات متداول' },
    { type: 'pro.tabs', label: 'تب‌های محتوا' },
    { type: 'pro.map', label: 'نقشه تعاملی' },
    { type: 'pro.trust_badges', label: 'نمادهای اعتماد ایرانی' },
    { type: 'pro.animated_headline', label: 'تیتر انیمیشنی' },
    { type: 'pro.call_to_action', label: 'باکس فراخوان اقدام' },
    { type: 'pro.price_list', label: 'لیست قیمت و منو' },
    { type: 'pro.table_of_contents', label: 'فهرست مطالب خودکار' },
];

const BLOCK_TYPE_LABELS: Record<string, string> = {
    section: 'بخش',
    container: 'کانتینر',
    heading: 'تیتر',
    rich_text: 'متن غنی',
    image: 'تصویر',
    button: 'دکمه',
    divider: 'جداکننده',
    spacer: 'فاصله‌گذار',
    safe_html: 'HTML امن',
    video: 'ویدئو',
    icon: 'آیکون',
    icon_list: 'فهرست آیکون‌دار',
};

function escapeHtml(raw: string): string {
    return raw.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

function resolveStyleScalar(v: unknown, viewport: ViewportMode): string {
    if (typeof v === 'object' && v !== null) {
        const obj = v as Record<string, unknown>;
        if (typeof obj.$token === 'string') return `var(--nv-${obj.$token.replaceAll('.', '-')})`;
        if (obj[viewport] !== undefined) return String(obj[viewport]);
        if (obj.desktop !== undefined) return String(obj.desktop);
    }
    return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

function nodeInlineStyle(node: BuilderNode, viewport: ViewportMode): string {
    const s = node.style ?? {};
    const parts: string[] = [];

    const bg = resolveStyleScalar(s.background, viewport);
    if (bg) parts.push(`background-color:${bg}`);
    const color = resolveStyleScalar(s.color, viewport);
    if (color) parts.push(`color:${color}`);
    const padBlock = resolveStyleScalar(s.padding_block, viewport);
    if (padBlock) parts.push(`padding-block:${/^\d+$/.test(padBlock) ? `${padBlock}px` : padBlock}`);
    const padInline = resolveStyleScalar(s.padding_inline, viewport);
    if (padInline) parts.push(`padding-inline:${/^\d+$/.test(padInline) ? `${padInline}px` : padInline}`);
    const radius = resolveStyleScalar(s.border_radius, viewport);
    if (radius) parts.push(`border-radius:${/^\d+$/.test(radius) ? `${radius}px` : radius}`);
    const align = resolveStyleScalar(s.text_align, viewport);
    if (align) parts.push(`text-align:${align}`);

    if (node.type === 'container') {
        const settings = node.settings ?? {};
        const layout = settings.layout === 'grid' ? 'grid' : 'flex';
        parts.push(`display:${layout}`);
        if (layout === 'grid') {
            const cols =
                typeof settings.columns === 'object' && settings.columns !== null
                    ? Number((settings.columns as Record<string, unknown>)[viewport] ?? (settings.columns as Record<string, unknown>).desktop ?? 1)
                    : Number(settings.columns ?? 1);
            parts.push(`grid-template-columns:repeat(${Math.max(1, cols)},minmax(0,1fr))`);
        }
        if (settings.gap !== undefined) parts.push(`gap:${Number(settings.gap)}px`);
    }

    return parts.join(';');
}

function renderCanvasHtml(nodes: BuilderNode[] | undefined, selectedId: string | null, viewport: ViewportMode): string {
    if (!Array.isArray(nodes)) {
        return '';
    }

    return nodes
        .map((node) => {
            const isSelected = node.id === selectedId;
            const outline = isSelected ? '2px solid #0f766e' : '1px dashed #cbd5e1';
            const inner = renderCanvasHtml(node.children, selectedId, viewport);
            const settings = node.settings ?? {};
            const style = nodeInlineStyle(node, viewport);

            let content = inner;
            if (!content) {
                switch (node.type) {
                    case 'heading': {
                        const lvl = Math.min(6, Math.max(1, Number(settings.level ?? 2)));
                        content = `<h${lvl} data-inline-field="text" style="margin:0;">${escapeHtml(String(settings.text ?? 'عنوان'))}</h${lvl}>`;
                        break;
                    }
                    case 'rich_text':
                    case 'safe_html':
                        content = String(settings.html ?? '<p>متن...</p>');
                        break;
                    case 'button':
                        content = `<span data-inline-field="label" style="display:inline-block;background:#0f766e;color:#fff;padding:8px 18px;border-radius:8px;font-weight:500;">${escapeHtml(String(settings.label ?? 'دکمه'))}</span>`;
                        break;
                    case 'image':
                        content = settings.src
                            ? `<img src="${escapeHtml(String(settings.src))}" alt="${escapeHtml(String(settings.alt ?? ''))}" style="max-inline-size:100%;border-radius:6px;">`
                            : '<div style="background:#e7e5e4;padding:24px;text-align:center;color:#57534e;border-radius:6px;">تصویر (انتخاب از رسانه)</div>';
                        break;
                    case 'video':
                        content = settings.url
                            ? `<video controls style="width:100%;border-radius:8px;"><source src="${escapeHtml(String(settings.url))}"></video>`
                            : '<div style="background:#e7e5e4;padding:20px;text-align:center;border-radius:8px;">بلوک ویدئو</div>';
                        break;
                    case 'icon':
                        content = `<span style="font-size:${Math.max(12, Number(settings.size ?? 28))}px;">${escapeHtml(String(settings.symbol ?? '★'))}</span>`;
                        break;
                    case 'icon_list': {
                        const lines = String(settings.items ?? '').split('\n').filter(Boolean);
                        const ic = escapeHtml(String(settings.icon ?? '✓'));
                        content = `<ul style="list-style:none;padding:0;margin:0;">${lines.map((l) => `<li>${ic} ${escapeHtml(l)}</li>`).join('')}</ul>`;
                        break;
                    }
                    case 'gallery': {
                        const urls = String(settings.images ?? '').split('\n').filter(Boolean);
                        const cols = Math.max(1, Number(settings.columns ?? 3));
                        content = urls.length
                            ? `<div style="display:grid;grid-template-columns:repeat(${cols},minmax(0,1fr));gap:8px;">${urls.map((u) => `<img src="${escapeHtml(u)}" style="width:100%;border-radius:6px;">`).join('')}</div>`
                            : '<div style="background:#e7e5e4;padding:20px;text-align:center;border-radius:8px;">گالری تصاویر</div>';
                        break;
                    }
                    case 'accordion':
                    case 'tabs': {
                        const rows = String(settings.items ?? '').split('\n').filter(Boolean);
                        content = rows
                            .map((r) => {
                                const [t, b] = r.split('|');
                                return `<div style="border:1px solid #d6d3d1;border-radius:6px;padding:8px;margin-bottom:4px;"><strong>${escapeHtml(t ?? '')}</strong><div style="font-size:12px;color:#57534e;">${escapeHtml(b ?? '')}</div></div>`;
                            })
                            .join('');
                        break;
                    }
                    case 'map':
                        content = `<div style="border:1px solid #d6d3d1;border-radius:8px;padding:12px;">📍 نقشه: ${escapeHtml(String(settings.address ?? 'تهران'))}</div>`;
                        break;
                    case 'trust_badges':
                        content = '<div style="display:flex;gap:8px;"><span style="border:1px solid #d6d3d1;padding:6px 12px;border-radius:6px;">اینماد</span><span style="border:1px solid #d6d3d1;padding:6px 12px;border-radius:6px;">ساماندهی</span></div>';
                        break;
                    case 'divider':
                        content = '<hr style="border:none;border-top:1px solid #d6d3d1;margin:8px 0;">';
                        break;
                    case 'spacer':
                        content = `<div style="block-size:${Math.max(8, Number(settings.height ?? 32))}px;"></div>`;
                        break;
                    default:
                        content = `<div style="padding:12px;background:#f0fdfa;border:1px solid #99f6e4;border-radius:6px;color:#0f766e;font-size:12px;">بلوک پویا: ${escapeHtml(node.type)}</div>`;
                }
            }

            return `<div data-node-id="${node.id}" style="outline:${outline};outline-offset:2px;padding:8px;margin-block:6px;cursor:pointer;${style}">${content}</div>`;
        })
        .join('');
}

function LayerTree({
    nodes,
    selectedId,
    onSelect,
    onReorder,
    depth = 0,
}: {
    nodes: BuilderNode[];
    selectedId: string | null;
    onSelect: (id: string) => void;
    onReorder: (dragId: string, targetId: string) => void;
    depth?: number;
}) {
    return (
        <div className="space-y-0.5">
            {(nodes ?? []).map((node) => (
                <div key={node.id}>
                    <button
                        type="button"
                        draggable
                        onDragStart={(e) => e.dataTransfer.setData('application/novera-layer', node.id)}
                        onDragOver={(e) => e.preventDefault()}
                        onDrop={(e) => {
                            e.preventDefault();
                            const dragId = e.dataTransfer.getData('application/novera-layer');
                            if (dragId && dragId !== node.id) {
                                onReorder(dragId, node.id);
                            }
                        }}
                        onClick={() => onSelect(node.id)}
                        style={{ paddingInlineStart: `${depth * 12 + 8}px` }}
                        className={`flex w-full items-center justify-between rounded px-2 py-1 text-start text-xs ${
                            node.id === selectedId ? 'bg-[#6658E8]/15 font-semibold text-[#6658E8]' : 'hover:bg-stone-100 text-stone-700'
                        }`}
                    >
                        <span className="truncate">{BLOCK_TYPE_LABELS[node.type] ?? PRO_SHOWCASE_BLOCKS.find((p) => p.type === node.type)?.label ?? node.type}</span>
                        <span className="font-mono text-[10px] text-stone-400">#{node.id.slice(-4)}</span>
                    </button>
                    {Array.isArray(node.children) && node.children.length > 0 && (
                        <LayerTree nodes={node.children} selectedId={selectedId} onSelect={onSelect} onReorder={onReorder} depth={depth + 1} />
                    )}
                </div>
            ))}
        </div>
    );
}

export function EditorApp({
    documentTitle,
    blocks,
    sdk,
    previewUrl,
    mediaListUrl,
    mediaUploadUrl,
    csrfToken,
    onSaveDraft,
    onPublish,
}: EditorAppProps) {
    const {
        document: doc,
        selectedNodeId,
        viewport,
        styleState,
        direction,
        editorMode,
        isDirty,
        undoStack,
        redoStack,
        selectNode,
        setViewport,
        setStyleState,
        setDirection,
        setEditorMode,
        addChildNode,
        updateNodeSetting,
        updateNodeResponsiveStyle,
        updateDocumentMeta,
        moveNode,
        reorderNodes,
        removeNode,
        undo,
        redo,
    } = useBuilderStore();

    const [, setSdkTick] = useState(0);
    useEffect(() => sdk.subscribe(() => setSdkTick((t) => t + 1)), [sdk]);

    const [search, setSearch] = useState('');
    const [leftTab, setLeftTab] = useState<'blocks' | 'layers'>('blocks');
    const [statusMessage, setStatusMessage] = useState<string | null>(null);
    const [tokensOpen, setTokensOpen] = useState(false);
    const [mediaTargetKey, setMediaTargetKey] = useState<string | null>(null);
    const iframeRef = useRef<HTMLIFrameElement | null>(null);

    const allBlocks = useMemo(() => {
        const map = new Map<string, BlockMetadata>();
        for (const b of blocks) map.set(b.type, b);
        for (const b of sdk.getExtraBlocks()) map.set(b.type, b);
        return Array.from(map.values());
    }, [blocks, sdk, doc]);

    const runAction = async (action: (() => Promise<void>) | undefined, successText: string) => {
        if (!action) return;
        try {
            setStatusMessage('در حال ذخیره...');
            await action();
            setStatusMessage(successText);
            window.setTimeout(() => setStatusMessage(null), 2500);
        } catch (err) {
            setStatusMessage(`خطا: ${err instanceof Error ? err.message : 'نامشخص'}`);
        }
    };

    useEffect(() => {
        if (!isDirty || !onSaveDraft) return;
        const timer = window.setTimeout(() => {
            void onSaveDraft(true).catch(() => undefined);
        }, 5000);
        return () => window.clearTimeout(timer);
    }, [isDirty, doc, onSaveDraft]);

    const selectedNode = useMemo(
        () => (selectedNodeId ? findNodeById(doc.sections, selectedNodeId) : null),
        [doc.sections, selectedNodeId],
    );

    const selectedMeta = useMemo(
        () => (selectedNode ? allBlocks.find((b) => b.type === selectedNode.type) : undefined),
        [allBlocks, selectedNode],
    );

    const filteredBlocks = useMemo(
        () => allBlocks.filter((b) => b.label.includes(search) || b.type.includes(search.toLowerCase())),
        [allBlocks, search],
    );

    const tokens = (doc.meta?.tokens as Record<string, string> | undefined) ?? {};

    const canvasSrcDoc = useMemo(() => {
        const body = renderCanvasHtml(doc.sections, selectedNodeId, viewport);
        const fontHref = `${window.location.origin}/fonts/vazirmatn/index.css`;
        const primary = tokens.primary || '#0f766e';
        const bg = tokens.bg || '#fafaf9';
        const surface = tokens.surface || '#ffffff';
        const text = tokens.text || '#1c1917';

        return `<!DOCTYPE html><html dir="${direction}"><head><meta charset="utf-8"><link rel="stylesheet" href="${fontHref}"><style>:root{--nv-color-surface:${surface};--nv-color-bg:${bg};--nv-color-text:${text};--nv-color-primary:${primary};}body{margin:0;padding:16px;font-family:'Vazirmatn',system-ui,sans-serif;line-height:1.75;background:var(--nv-color-bg);color:var(--nv-color-text);}</style></head><body>${body || '<p style="color:#78716c;text-align:center;">برای شروع یک بلوک را بکشید یا کلیک کنید</p>'}<script>
document.addEventListener('click',function(e){var el=e.target.closest('[data-node-id]');if(el){window.parent.postMessage({kind:'NOVERA_SELECT_NODE',payload:{nodeId:el.getAttribute('data-node-id')}},'*');}});
document.addEventListener('dblclick',function(e){var fieldEl=e.target.closest('[data-inline-field]');var nodeEl=e.target.closest('[data-node-id]');if(fieldEl&&nodeEl){fieldEl.setAttribute('contenteditable','true');fieldEl.focus();var onBlur=function(){fieldEl.removeAttribute('contenteditable');fieldEl.removeEventListener('blur',onBlur);window.parent.postMessage({kind:'NOVERA_INLINE_EDIT',payload:{nodeId:nodeEl.getAttribute('data-node-id'),field:fieldEl.getAttribute('data-inline-field'),value:fieldEl.innerText}},'*');};fieldEl.addEventListener('blur',onBlur);}});
</script></body></html>`;
    }, [doc.sections, selectedNodeId, direction, viewport, tokens]);

    useEffect(() => {
        const onMessage = (event: MessageEvent<BridgeMessage>) => {
            if (event.source !== iframeRef.current?.contentWindow) {
                return;
            }
            if (event.data?.kind === 'NOVERA_SELECT_NODE') {
                selectNode(event.data.payload.nodeId);
            } else if (event.data?.kind === 'NOVERA_INLINE_EDIT') {
                const { nodeId, field, value } = event.data.payload;
                updateNodeSetting(nodeId, field, value);
            }
        };
        window.addEventListener('message', onMessage);
        return () => window.removeEventListener('message', onMessage);
    }, [selectNode, updateNodeSetting]);

    const handleAddBlock = (meta: BlockMetadata) => {
        const defaults: Record<string, unknown> = {};
        for (const [key, field] of Object.entries(meta.settings_schema)) {
            if (field.default !== undefined) defaults[key] = field.default;
        }
        const newNode: BuilderNode = {
            id: `n_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 6)}`,
            type: meta.type,
            schema_version: meta.schema_version,
            settings: defaults,
            style: {},
            children: [],
        };
        const targetParent =
            meta.type === 'section'
                ? null
                : selectedNode && (selectedNode.type === 'section' || selectedNode.type === 'container')
                  ? selectedNode.id
                  : (doc.sections[0]?.id ?? null);
        addChildNode(targetParent, newNode);
    };

    const readNodeStyleValue = (prop: string): string => {
        if (!selectedNode) return '';
        const st = selectedNode.style ?? {};
        if (styleState === 'hover') {
            const hoverMap = st.hover as Record<string, unknown> | undefined;
            return hoverMap?.[prop] !== undefined ? String(hoverMap[prop]) : '';
        }
        const val = st[prop];
        if (typeof val === 'object' && val !== null) {
            const obj = val as Record<string, unknown>;
            return obj[viewport] !== undefined ? String(obj[viewport]) : '';
        }
        return viewport === 'desktop' && val !== undefined ? String(val) : '';
    };

    const topbarSlots = sdk.getSlots('topbar.actions');
    const inspectorSlots = sdk.getSlots('inspector.tabs');
    const sidebarSlots = sdk.getSlots('sidebar.panels');
    const hasPro = sdk.getExtraBlocks().length > 0 || topbarSlots.length > 0;
    const freeBlocks = filteredBlocks.filter((b) => !b.type.startsWith('pro.'));
    const proBlocks = filteredBlocks.filter((b) => b.type.startsWith('pro.'));

    return (
        <div dir="rtl" className="flex h-screen flex-col bg-[#F4F6FA] text-[#111521]">
            <header className="flex flex-wrap items-center justify-between gap-2 border-b border-[#343E52] bg-[#111521] text-[#F4F6FA] px-4 py-2">
                <div className="flex items-center gap-3">
                    <svg width="22" height="22" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <polygon points="4,28 4,4 11,4 21,20 21,4 28,4 28,28 21,28 11,12 11,28" fill="#6658E8" />
                        <polygon points="11,4 21,20 21,12 15,4" fill="#C7F36B" />
                    </svg>
                    <span className="font-semibold">{documentTitle}</span>
                    <span className={`inline-flex items-center gap-1 rounded px-2.5 py-0.5 text-[11px] font-semibold ${hasPro ? 'bg-[#C7F36B] text-[#111521]' : 'bg-[#252C3A] text-[#D5DCE6]'}`}>
                        {hasPro ? 'نسخه پرو فعال' : 'نسخه رایگان'}
                    </span>
                    {isDirty && <span className="rounded bg-amber-400/20 px-2 py-0.5 text-xs text-amber-300">ذخیره‌نشده</span>}
                </div>

                <div className="flex items-center gap-1">
                    <button type="button" onClick={undo} disabled={undoStack.length === 0} aria-label="بازگردانی" className="rounded p-2 hover:bg-[#252C3A] disabled:opacity-40">
                        <Undo2 className="h-4 w-4" />
                    </button>
                    <button type="button" onClick={redo} disabled={redoStack.length === 0} aria-label="تکرار" className="rounded p-2 hover:bg-[#252C3A] disabled:opacity-40">
                        <Redo2 className="h-4 w-4" />
                    </button>
                    <div className="mx-2 h-5 w-px bg-[#343E52]" />
                    <button type="button" onClick={() => setViewport('desktop')} aria-label="دسکتاپ" className={`rounded p-2 ${viewport === 'desktop' ? 'bg-[#6658E8] text-white' : 'hover:bg-[#252C3A]'}`}>
                        <Monitor className="h-4 w-4" />
                    </button>
                    <button type="button" onClick={() => setViewport('tablet')} aria-label="تبلت" className={`rounded p-2 ${viewport === 'tablet' ? 'bg-[#6658E8] text-white' : 'hover:bg-[#252C3A]'}`}>
                        <Tablet className="h-4 w-4" />
                    </button>
                    <button type="button" onClick={() => setViewport('mobile')} aria-label="موبایل" className={`rounded p-2 ${viewport === 'mobile' ? 'bg-[#6658E8] text-white' : 'hover:bg-[#252C3A]'}`}>
                        <Smartphone className="h-4 w-4" />
                    </button>
                    <div className="mx-2 h-5 w-px bg-[#343E52]" />
                    <button type="button" onClick={() => setEditorMode(editorMode === 'simple' ? 'advanced' : 'simple')} className="rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]">
                        {editorMode === 'simple' ? 'حالت ساده' : 'حالت پیشرفته'}
                    </button>
                    <button type="button" onClick={() => setTokensOpen(true)} className="inline-flex items-center gap-1 rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]">
                        <Palette className="h-3.5 w-3.5 text-[#78C9D4]" />
                        توکن‌ها
                    </button>
                </div>

                <div className="flex items-center gap-2">
                    {statusMessage && <span className="rounded bg-[#C7F36B] px-2.5 py-1 text-xs font-semibold text-[#111521]">{statusMessage}</span>}
                    {topbarSlots.map((slot) => {
                        const SlotComp = slot.component;
                        return (
                            <ErrorBoundary key={slot.id} label={slot.source}>
                                <SlotComp />
                            </ErrorBoundary>
                        );
                    })}
                    {previewUrl && (
                        <a href={previewUrl} target="_blank" rel="noreferrer" className="rounded border border-[#343E52] px-2.5 py-1.5 text-xs hover:bg-[#252C3A]">
                            مشاهده
                        </a>
                    )}
                    <button
                        type="button"
                        onClick={() => void runAction(() => onSaveDraft?.(false) ?? Promise.resolve(), 'پیش‌نویس ذخیره شد')}
                        className="rounded border border-[#343E52] bg-[#252C3A] px-2.5 py-1.5 text-xs hover:border-[#6658E8]"
                    >
                        ذخیره پیش‌نویس
                    </button>
                    <button
                        type="button"
                        onClick={() => void runAction(onPublish, 'منتشر شد')}
                        className="inline-flex items-center gap-1.5 rounded bg-[#6658E8] px-3.5 py-1.5 text-sm font-medium text-white hover:bg-[#5345D6]"
                    >
                        <UploadCloud className="h-4 w-4" />
                        انتشار
                    </button>
                </div>
            </header>

            <div className="flex min-h-0 flex-1">
                <aside className="flex w-64 flex-col border-e border-stone-200 bg-white p-3">
                    <div className="mb-3 grid grid-cols-2 gap-1 rounded bg-stone-100 p-1 text-xs">
                        <button
                            type="button"
                            onClick={() => setLeftTab('blocks')}
                            className={`rounded py-1 ${leftTab === 'blocks' ? 'bg-white font-semibold shadow-xs' : 'text-stone-600'}`}
                        >
                            بلوک‌ها
                        </button>
                        <button
                            type="button"
                            onClick={() => setLeftTab('layers')}
                            className={`inline-flex items-center justify-center gap-1 rounded py-1 ${leftTab === 'layers' ? 'bg-white font-semibold shadow-xs' : 'text-stone-600'}`}
                        >
                            <Layers className="h-3.5 w-3.5" />
                            لایه‌ها
                        </button>
                    </div>

                    {leftTab === 'blocks' ? (
                        <>
                            <input
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="جست‌وجوی بلوک..."
                                className="mb-3 w-full rounded border border-stone-300 px-2.5 py-1.5 text-sm"
                            />
                            <div className="flex-1 space-y-3 overflow-y-auto">
                                <div className="space-y-1.5">
                                    <div className="text-[11px] font-semibold text-stone-500">بلوک‌های رایگان</div>
                                    {freeBlocks.map((meta) => (
                                        <button
                                            key={meta.type}
                                            type="button"
                                            draggable
                                            onDragStart={(e) => e.dataTransfer.setData('application/novera-block', meta.type)}
                                            onClick={() => handleAddBlock(meta)}
                                            className="flex w-full items-center justify-between rounded border border-[#D5DCE6] px-2.5 py-2 text-start text-sm hover:border-[#6658E8] hover:bg-[#6658E8]/5"
                                        >
                                            <span>{meta.label}</span>
                                            <Plus className="h-4 w-4 text-stone-500" />
                                        </button>
                                    ))}
                                </div>

                                <div className="space-y-1.5 border-t border-[#D5DCE6] pt-3">
                                    <div className="flex items-center justify-between text-[11px] font-semibold text-[#6658E8]">
                                        <span>بلوک‌های پرو (Pro)</span>
                                        {!hasPro && <span className="text-amber-700">نیاز به لایسنس</span>}
                                    </div>
                                    {hasPro
                                        ? proBlocks.map((meta) => (
                                              <button
                                                  key={meta.type}
                                                  type="button"
                                                  draggable
                                                  onDragStart={(e) => e.dataTransfer.setData('application/novera-block', meta.type)}
                                                  onClick={() => handleAddBlock(meta)}
                                                  className="flex w-full items-center justify-between rounded border border-[#6658E8]/30 bg-[#6658E8]/5 px-2.5 py-2 text-start text-sm hover:border-[#6658E8]"
                                              >
                                                  <span>{meta.label}</span>
                                                  <Plus className="h-4 w-4 text-[#6658E8]" />
                                              </button>
                                          ))
                                        : PRO_SHOWCASE_BLOCKS.map((item) => (
                                              <div
                                                  key={item.type}
                                                  title="این بلوک در نسخه صفحه‌ساز پرو فعال می‌شود"
                                                  className="flex w-full items-center justify-between rounded border border-dashed border-stone-300 bg-stone-50 px-2.5 py-2 text-start text-xs text-stone-500"
                                              >
                                                  <span>{item.label}</span>
                                                  <span className="inline-flex items-center gap-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-800">
                                                      <Lock className="h-3 w-3" />
                                                      پرو
                                                  </span>
                                              </div>
                                          ))}
                                </div>
                            </div>
                        </>
                    ) : (
                        <div className="flex-1 overflow-y-auto">
                            <LayerTree nodes={doc.sections ?? []} selectedId={selectedNodeId} onSelect={selectNode} onReorder={reorderNodes} />
                        </div>
                    )}

                    {sidebarSlots.map((slot) => {
                        const SlotComp = slot.component;
                        return (
                            <ErrorBoundary key={slot.id} label={slot.source}>
                                <div className="mt-3 border-t border-stone-200 pt-3">
                                    <SlotComp />
                                </div>
                            </ErrorBoundary>
                        );
                    })}
                </aside>

                <main
                    className="flex flex-1 justify-center overflow-auto p-6"
                    onDragOver={(e) => e.preventDefault()}
                    onDrop={(e) => {
                        e.preventDefault();
                        const blockType = e.dataTransfer.getData('application/novera-block');
                        if (blockType) {
                            const meta = allBlocks.find((b) => b.type === blockType);
                            if (meta) handleAddBlock(meta);
                        }
                    }}
                >
                    <iframe
                        ref={iframeRef}
                        title="Novera Page Builder Canvas"
                        sandbox="allow-scripts"
                        srcDoc={canvasSrcDoc}
                        style={{ inlineSize: VIEWPORT_WIDTHS[viewport] }}
                        className="h-full rounded-lg border border-stone-300 bg-white shadow-sm transition-all"
                    />
                </main>

                <aside className="flex w-76 flex-col border-s border-stone-200 bg-white p-3">
                    <h2 className="mb-3 text-sm font-semibold text-stone-700">تنظیمات بلوک</h2>
                    {selectedNode ? (
                        <div className="space-y-3 overflow-y-auto">
                            <div className="flex items-center justify-between rounded bg-stone-50 px-2.5 py-1.5 text-xs">
                                <span className="font-semibold">{selectedMeta?.label ?? BLOCK_TYPE_LABELS[selectedNode.type] ?? selectedNode.type}</span>
                                <div className="flex items-center gap-1">
                                    <button type="button" onClick={() => moveNode(selectedNode.id, 'up')} aria-label="انتقال به بالا" className="rounded p-1 hover:bg-stone-200">
                                        <ArrowUp className="h-3.5 w-3.5" />
                                    </button>
                                    <button type="button" onClick={() => moveNode(selectedNode.id, 'down')} aria-label="انتقال به پایین" className="rounded p-1 hover:bg-stone-200">
                                        <ArrowDown className="h-3.5 w-3.5" />
                                    </button>
                                    <button type="button" onClick={() => removeNode(selectedNode.id)} aria-label="حذف" className="rounded p-1 text-red-600 hover:bg-red-50">
                                        <Trash2 className="h-3.5 w-3.5" />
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
                                                onChange={(e) => updateNodeSetting(selectedNode.id, key, e.target.value)}
                                                className="w-full rounded border border-stone-300 px-2 py-1 text-sm"
                                            />
                                        ) : schema.type === 'media' ? (
                                            <div className="flex gap-1">
                                                <input
                                                    type="text"
                                                    value={String(selectedNode.settings?.[key] ?? '')}
                                                    onChange={(e) => updateNodeSetting(selectedNode.id, key, e.target.value)}
                                                    className="flex-1 rounded border border-stone-300 px-2 py-1 text-sm"
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() => setMediaTargetKey(key)}
                                                    className="inline-flex items-center gap-1 rounded border border-stone-300 px-2 py-1 text-xs hover:bg-stone-100"
                                                >
                                                    <ImageIcon className="h-3.5 w-3.5" />
                                                    انتخاب
                                                </button>
                                            </div>
                                        ) : (
                                            <input
                                                type={schema.type === 'number' ? 'number' : 'text'}
                                                value={String(selectedNode.settings?.[key] ?? '')}
                                                onChange={(e) =>
                                                    updateNodeSetting(
                                                        selectedNode.id,
                                                        key,
                                                        schema.type === 'number' ? Number(e.target.value) : e.target.value,
                                                    )
                                                }
                                                className="w-full rounded border border-stone-300 px-2 py-1 text-sm"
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
                                            onClick={() => setStyleState('normal')}
                                            className={`rounded px-1.5 py-0.5 ${styleState === 'normal' ? 'bg-white font-semibold' : ''}`}
                                        >
                                            عادی
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setStyleState('hover')}
                                            className={`rounded px-1.5 py-0.5 ${styleState === 'hover' ? 'bg-white font-semibold' : ''}`}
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
                                            value={readNodeStyleValue('background')}
                                            onChange={(e) => updateNodeResponsiveStyle(selectedNode.id, 'background', e.target.value, viewport, styleState)}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">رنگ متن</span>
                                        <input
                                            type="text"
                                            placeholder="#1c1917"
                                            value={readNodeStyleValue('color')}
                                            onChange={(e) => updateNodeResponsiveStyle(selectedNode.id, 'color', e.target.value, viewport, styleState)}
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">فاصله عمودی (px)</span>
                                        <input
                                            type="number"
                                            value={readNodeStyleValue('padding_block')}
                                            onChange={(e) =>
                                                updateNodeResponsiveStyle(
                                                    selectedNode.id,
                                                    'padding_block',
                                                    e.target.value ? Number(e.target.value) : '',
                                                    viewport,
                                                    styleState,
                                                )
                                            }
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-stone-500">گردی گوشه (px)</span>
                                        <input
                                            type="number"
                                            value={readNodeStyleValue('border_radius')}
                                            onChange={(e) =>
                                                updateNodeResponsiveStyle(
                                                    selectedNode.id,
                                                    'border_radius',
                                                    e.target.value ? Number(e.target.value) : '',
                                                    viewport,
                                                    styleState,
                                                )
                                            }
                                            className="w-full rounded border border-stone-300 px-2 py-1"
                                        />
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
                                    <div className="font-semibold flex items-center gap-1">
                                        <Lock className="h-3.5 w-3.5" />
                                        امکانات صفحه‌ساز پرو
                                    </div>
                                    <p className="mt-1 text-[11px] text-amber-800">
                                        برچسب‌های پویا، شروط نمایش و قالب‌ساز با فعال‌سازی افزونه «صفحه‌ساز پرو» در دسترس قرار می‌گیرند.
                                    </p>
                                </div>
                            )}
                        </div>
                    ) : (
                        <p className="text-xs text-stone-500">یک بلوک را روی صفحه انتخاب کنید.</p>
                    )}
                </aside>
            </div>

            <MediaPickerModal
                open={mediaTargetKey !== null}
                mediaListUrl={mediaListUrl}
                mediaUploadUrl={mediaUploadUrl}
                csrfToken={csrfToken}
                onSelect={(item) => {
                    if (selectedNode && mediaTargetKey) {
                        updateNodeSetting(selectedNode.id, mediaTargetKey, item.url);
                    }
                }}
                onClose={() => setMediaTargetKey(null)}
            />

            {tokensOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-end bg-black/30">
                    <div className="h-full w-80 bg-white p-5 shadow-2xl border-s border-stone-200 space-y-4">
                        <div className="flex items-center justify-between border-b border-stone-200 pb-3">
                            <h3 className="font-bold text-sm">توکن‌های طراحی صفحه</h3>
                            <button type="button" onClick={() => setTokensOpen(false)} className="p-1 rounded hover:bg-stone-100">
                                <X className="w-4 h-4" />
                            </button>
                        </div>
                        {(['primary', 'bg', 'surface', 'text'] as const).map((tokenKey) => (
                            <label key={tokenKey} className="block text-xs">
                                <span className="mb-1 block font-mono text-stone-600">--nv-color-{tokenKey}</span>
                                <input
                                    type="text"
                                    value={tokens[tokenKey] ?? ''}
                                    placeholder={tokenKey === 'primary' ? '#0f766e' : '#ffffff'}
                                    onChange={(e) =>
                                        updateDocumentMeta('tokens', {
                                            ...tokens,
                                            [tokenKey]: e.target.value,
                                        })
                                    }
                                    className="w-full rounded border border-stone-300 px-2.5 py-1.5 text-sm"
                                />
                            </label>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}
