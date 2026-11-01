import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function EmptyState({ icon, title, children, action, className }: { icon?: ReactNode; title?: string; children: ReactNode; action?: ReactNode; className?: string }) {
    return (
        <div className={cn('flex flex-col items-center justify-center gap-3 rounded-2xl px-6 py-12 text-center', className)}>
            {icon && <div className="text-ink-3 [&_svg]:size-10 [&_svg]:stroke-[1.5]">{icon}</div>}
            {title && <h3 className="text-lg font-semibold">{title}</h3>}
            <p className="max-w-sm text-[15px] text-ink-2">{children}</p>
            {action}
        </div>
    );
}
