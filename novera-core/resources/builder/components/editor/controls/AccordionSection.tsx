import { useState, type ReactNode } from 'react';
import { ChevronDown } from 'lucide-react';

interface AccordionSectionProps {
    title: string;
    defaultOpen?: boolean;
    children: ReactNode;
}

export function AccordionSection({ title, defaultOpen = true, children }: AccordionSectionProps) {
    const [open, setOpen] = useState(defaultOpen);

    return (
        <div className="border-b border-stone-200 last:border-b-0">
            <button
                type="button"
                aria-expanded={open}
                onClick={() => setOpen((prev) => !prev)}
                className="flex w-full cursor-pointer items-center justify-between py-2.5 text-start text-xs font-bold text-[#111521] hover:text-[#6658E8]"
            >
                <span>{title}</span>
                <ChevronDown
                    className={`h-3.5 w-3.5 text-stone-500 transition-transform ${open ? 'rotate-180' : ''}`}
                    aria-hidden="true"
                />
            </button>
            {open && <div className="space-y-3 pb-3">{children}</div>}
        </div>
    );
}
