import { useEffect, useMemo, useState, type RefObject } from 'react';
import type { BuilderDocument, BuilderNode, DirectionMode, ViewportMode } from '../../types';
import { escapeHtml, VIEWPORT_WIDTHS } from './constants';
import { ColumnPresetPicker } from './presets/ColumnPresetPicker';

interface CanvasFrameProps {
    iframeRef: RefObject<HTMLIFrameElement | null>;
    doc: BuilderDocument;
    selectedNodeId: string | null;
    direction: DirectionMode;
    viewport: ViewportMode;
    customWidth?: number | null;
    tokens: Record<string, string>;
    fonts?: Record<string, string | number>;
    renderUrl?: string;
    csrfToken?: string;
    onDropBlockType: (blockType: string) => void;
    onSelectPreset?: (presetId: string) => void;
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

    return parts.join(';');
}

function renderFallbackHtml(nodes: BuilderNode[] | undefined, selectedId: string | null, viewport: ViewportMode): string {
    if (!Array.isArray(nodes)) return '';

    return nodes
        .map((node) => {
            const isSelected = node.id === selectedId;
            const outline = isSelected ? '2px solid #6658E8' : '1px dashed #cbd5e1';
            const inner = renderFallbackHtml(node.children, selectedId, viewport);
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
                        content = `<span data-inline-field="label" style="display:inline-block;background:#6658E8;color:#fff;padding:8px 18px;border-radius:6px;font-weight:500;">${escapeHtml(String(settings.label ?? 'دکمه'))}</span>`;
                        break;
                    case 'image':
                        content = settings.src
                            ? `<img src="${escapeHtml(String(settings.src))}" alt="${escapeHtml(String(settings.alt ?? ''))}" style="max-inline-size:100%;border-radius:6px;">`
                            : '<div style="background:#e7e5e4;padding:24px;text-align:center;color:#57534e;border-radius:6px;">تصویر (انتخاب از رسانه)</div>';
                        break;
                    case 'divider':
                        content = '<hr style="border:none;border-top:1px solid #d6d3d1;margin:8px 0;">';
                        break;
                    case 'spacer':
                        content = `<div style="block-size:${Math.max(8, Number(settings.height ?? 32))}px;"></div>`;
                        break;
                    default:
                        content = `<div style="padding:12px;background:#f4f6fa;border:1px solid #d5dce6;border-radius:6px;color:#252c3a;font-size:12px;">${escapeHtml(node.type)}</div>`;
                }
            }

            return `<div data-node-id="${node.id}" style="outline:${outline};outline-offset:2px;padding:8px;margin-block:6px;cursor:pointer;${style}">${content}</div>`;
        })
        .join('');
}

export function CanvasFrame({
    iframeRef,
    doc,
    selectedNodeId,
    direction,
    viewport,
    customWidth = null,
    tokens,
    fonts = {},
    renderUrl,
    csrfToken,
    onDropBlockType,
    onSelectPreset,
}: CanvasFrameProps) {
    const [serverHtml, setServerHtml] = useState<string | null>(null);
    const [serverCss, setServerCss] = useState<string>('');

    useEffect(() => {
        if (!renderUrl) {
            setServerHtml(null);
            setServerCss('');
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            try {
                const res = await fetch(renderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken ?? '',
                    },
                    body: JSON.stringify({ document: doc }),
                    signal: controller.signal,
                });
                if (!res.ok) return;
                const data = (await res.json()) as { html?: string; css?: string };
                if (typeof data.html === 'string') {
                    setServerHtml(data.html);
                    setServerCss(typeof data.css === 'string' ? data.css : '');
                }
            } catch {
                // Keep previous valid preview on transient/aborted requests
            }
        }, 180);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [doc, renderUrl, csrfToken]);

    const canvasSrcDoc = useMemo(() => {
        const origin = typeof window !== 'undefined' ? window.location.origin : '';
        const postHref = `${origin}/builder-assets/fonts/post/index.css`;
        const primary = tokens.primary || '#6658E8';
        const secondary = tokens.secondary || '#252C3A';
        const accent = tokens.accent || '#C7F36B';
        const bg = tokens.bg || '#F4F6FA';
        const surface = tokens.surface || '#FFFFFF';
        const text = tokens.text || '#111521';
        const border = tokens.border || '#D5DCE6';
        const fontFa = String(fonts.fa || 'Post');
        const fontEn = String(fonts.en || 'Space Grotesk');
        const baseSize = Number(fonts.base_size || 16);
        const lineHeight = Number(fonts.line_height || 1.7);

        const selectedRule = selectedNodeId
            ? `.nb-n-${selectedNodeId} { outline: 2px solid #6658E8; outline-offset: 2px; }`
            : '';

        const bodyHtml =
            serverHtml !== null ? serverHtml : renderFallbackHtml(doc.sections, selectedNodeId, viewport);

        const extraTokenVars = Object.entries(tokens)
            .filter(([k, v]) => /^[a-z0-9_-]+$/i.test(k) && typeof v === 'string' && v.trim() !== '')
            .map(([k, v]) => `--nv-color-${k}:${v.replace(/[;<>{}]/g, '')};`)
            .join('');

        return `<!DOCTYPE html><html dir="${direction}"><head><meta charset="utf-8"><link rel="stylesheet" href="${postHref}"><style>:root{--nv-color-surface:${surface};--nv-color-bg:${bg};--nv-color-text:${text};--nv-color-primary:${primary};--nv-color-secondary:${secondary};--nv-color-accent:${accent};--nv-color-border:${border};${extraTokenVars}--nv-font-fa:'${fontFa}';--nv-font-en:'${fontEn}';}body{margin:0;padding:16px;font-family:'${fontFa}','${fontEn}',system-ui,sans-serif;font-size:${baseSize}px;line-height:${lineHeight};background:var(--nv-color-bg);color:var(--nv-color-text);}[class*="nb-n-"]{cursor:pointer;transition:outline-color 120ms ease;}${serverCss}${selectedRule}</style></head><body>${bodyHtml || '<p style="color:#8792A5;text-align:center;">برای شروع یک بلوک را بکشید یا کلیک کنید</p>'}<script>
function resolveNodeId(target){var el=target.closest('[data-node-id], [class*="nb-n-"]');if(!el)return null;var id=el.getAttribute('data-node-id');if(!id){var m=el.className.match(/nb-n-([a-zA-Z0-9_-]+)/);if(m)id=m[1];}return id;}
document.addEventListener('click',function(e){var id=resolveNodeId(e.target);if(id){window.parent.postMessage({kind:'NOVERA_SELECT_NODE',payload:{nodeId:id}},'*');}else{window.parent.postMessage({kind:'NOVERA_CANVAS_CLICK',payload:{}},'*');}});
document.addEventListener('contextmenu',function(e){var id=resolveNodeId(e.target);if(!id)return;e.preventDefault();window.parent.postMessage({kind:'NOVERA_CONTEXT_MENU',payload:{nodeId:id,clientX:e.clientX,clientY:e.clientY}},'*');});
document.addEventListener('dblclick',function(e){var fieldEl=e.target.closest('[data-inline-field]');var nodeEl=e.target.closest('[data-node-id]');if(fieldEl&&nodeEl){fieldEl.setAttribute('contenteditable','true');fieldEl.focus();var onBlur=function(){fieldEl.removeAttribute('contenteditable');fieldEl.removeEventListener('blur',onBlur);window.parent.postMessage({kind:'NOVERA_INLINE_EDIT',payload:{nodeId:nodeEl.getAttribute('data-node-id'),field:fieldEl.getAttribute('data-inline-field'),value:fieldEl.innerText}},'*');};fieldEl.addEventListener('blur',onBlur);}});
</script></body></html>`;
    }, [serverHtml, serverCss, doc.sections, selectedNodeId, direction, viewport, tokens]);

    return (
        <main
            className="flex flex-1 flex-col items-center gap-3 overflow-auto p-4"
            onDragOver={(e) => e.preventDefault()}
            onDrop={(e) => {
                e.preventDefault();
                const blockType = e.dataTransfer.getData('application/novera-block');
                if (blockType) {
                    onDropBlockType(blockType);
                }
            }}
        >
            <iframe
                ref={iframeRef}
                title="Novera Page Builder Canvas"
                sandbox="allow-scripts"
                srcDoc={canvasSrcDoc}
                style={{ inlineSize: customWidth ? `${customWidth}px` : VIEWPORT_WIDTHS[viewport] }}
                className="min-h-0 w-full max-w-full flex-1 rounded-lg border border-stone-300 bg-white shadow-sm transition-all"
            />
            {onSelectPreset && (
                <ColumnPresetPicker onSelectPreset={onSelectPreset} />
            )}
        </main>
    );
}
