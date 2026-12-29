import { useEffect, useRef } from 'react';
import type { LayerContextAction, LayerContextActionId } from './contextMenuUtils';

interface LayerContextMenuProps {
    x: number;
    y: number;
    title: string;
    actions: LayerContextAction[];
    onAction: (actionId: LayerContextActionId) => void;
    onClose: () => void;
}

export function LayerContextMenu({ x, y, title, actions, onAction, onClose }: LayerContextMenuProps) {
    const menuRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                onClose();
            }
        };
        const onPointerDown = (e: MouseEvent) => {
            if (menuRef.current && !menuRef.current.contains(e.target as Node)) {
                onClose();
            }
        };
        const onBlur = () => onClose();
        const onResize = () => onClose();

        window.addEventListener('keydown', onKeyDown, true);
        window.addEventListener('mousedown', onPointerDown, true);
        window.addEventListener('blur', onBlur);
        window.addEventListener('resize', onResize);

        return () => {
            window.removeEventListener('keydown', onKeyDown, true);
            window.removeEventListener('mousedown', onPointerDown, true);
            window.removeEventListener('blur', onBlur);
            window.removeEventListener('resize', onResize);
        };
    }, [onClose]);

    const menuWidth = 216;
    const menuHeight = 360;
    const safeLeft = Math.max(8, Math.min(x, window.innerWidth - menuWidth - 8));
    const safeTop = Math.max(8, Math.min(y, window.innerHeight - menuHeight - 8));

    return (
        <div
            ref={menuRef}
            role="menu"
            aria-label={`منوی لایه ${title}`}
            style={{ left: `${safeLeft}px`, top: `${safeTop}px`, width: `${menuWidth}px` }}
            onContextMenu={(e) => e.preventDefault()}
            className="fixed z-[100] overflow-hidden rounded-md border border-stone-300 bg-white py-1 shadow-xl"
        >
            <div className="truncate border-b border-stone-100 px-3 py-1.5 text-[11px] font-bold text-[#111521]">
                {title}
            </div>
            {actions.map((action) => (
                <div key={action.id}>
                    {action.dividerBefore && <div className="my-1 border-t border-stone-100" />}
                    <button
                        type="button"
                        role="menuitem"
                        disabled={action.disabled}
                        onClick={() => {
                            if (action.disabled) return;
                            onAction(action.id);
                            onClose();
                        }}
                        className={`flex w-full cursor-pointer items-center justify-between px-3 py-1.5 text-start text-xs disabled:cursor-not-allowed disabled:opacity-40 ${
                            action.danger
                                ? 'text-red-600 hover:bg-red-50'
                                : 'text-stone-700 hover:bg-[#6658E8]/10 hover:text-[#111521]'
                        }`}
                    >
                        <span>{action.label}</span>
                        {action.shortcut && (
                            <span className="font-mono text-[10px] text-stone-400">{action.shortcut}</span>
                        )}
                    </button>
                </div>
            ))}
        </div>
    );
}
