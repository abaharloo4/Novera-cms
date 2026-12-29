import { useCallback, useEffect, useRef, useState, type ReactNode } from 'react';
import { createPortal } from 'react-dom';

interface TooltipProps {
    label: string;
    shortcut?: string;
    position?: 'top' | 'bottom';
    children: ReactNode;
}

export function Tooltip({ label, shortcut, position = 'bottom', children }: TooltipProps) {
    const triggerRef = useRef<HTMLSpanElement | null>(null);
    const [coords, setCoords] = useState<{ left: number; top: number; placement: 'top' | 'bottom' } | null>(null);

    const updatePosition = useCallback(() => {
        const el = triggerRef.current;
        if (!el) return;
        const rect = el.getBoundingClientRect();
        const estimatedWidth = 220;
        const centerX = rect.left + rect.width / 2;
        const safeLeft = Math.max(estimatedWidth / 2 + 8, Math.min(centerX, window.innerWidth - estimatedWidth / 2 - 8));

        const preferTop = position === 'top';
        const hasRoomTop = rect.top > 44;
        const hasRoomBottom = window.innerHeight - rect.bottom > 44;
        const placement: 'top' | 'bottom' = preferTop
            ? hasRoomTop
                ? 'top'
                : 'bottom'
            : hasRoomBottom
              ? 'bottom'
              : 'top';

        const top = placement === 'top' ? rect.top - 8 : rect.bottom + 8;
        setCoords({ left: safeLeft, top, placement });
    }, [position]);

    const show = () => updatePosition();
    const hide = () => setCoords(null);

    useEffect(() => {
        if (!coords) return;
        const onScrollOrResize = () => setCoords(null);
        window.addEventListener('scroll', onScrollOrResize, true);
        window.addEventListener('resize', onScrollOrResize);
        return () => {
            window.removeEventListener('scroll', onScrollOrResize, true);
            window.removeEventListener('resize', onScrollOrResize);
        };
    }, [coords]);

    return (
        <>
            <span
                ref={triggerRef}
                onMouseEnter={show}
                onMouseLeave={hide}
                onFocus={show}
                onBlur={hide}
                className="inline-flex"
            >
                {children}
            </span>
            {coords &&
                typeof document !== 'undefined' &&
                createPortal(
                    <span
                        role="tooltip"
                        style={{
                            left: `${coords.left}px`,
                            top: `${coords.top}px`,
                            transform: coords.placement === 'top' ? 'translate(-50%, -100%)' : 'translate(-50%, 0)',
                        }}
                        className="pointer-events-none fixed z-[9999] max-w-[240px] whitespace-nowrap rounded border border-[#343E52] bg-[#111521] px-2 py-1 text-[11px] font-medium text-[#F4F6FA] shadow-lg"
                    >
                        <span className="inline-flex items-center gap-1.5">
                            <span className="truncate">{label}</span>
                            {shortcut && (
                                <kbd className="rounded bg-[#252C3A] px-1 py-0.5 font-mono text-[9px] text-[#C7F36B]">
                                    {shortcut}
                                </kbd>
                            )}
                        </span>
                    </span>,
                    document.body,
                )}
        </>
    );
}
