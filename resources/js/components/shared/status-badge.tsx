import { cn } from '@/lib/utils';
import type { Status, Tone } from '@/types';

const TONES: Record<Tone, string> = {
    success: 'bg-success-bg text-success',
    warning: 'bg-warning-bg text-warning',
    danger: 'bg-danger-bg text-danger',
    info: 'bg-info-bg text-info',
    neutral: 'bg-ice text-ink-2',
    dark: 'bg-charcoal text-smoke',
};

/** Label status berbentuk pill. Status selalu ditulis dengan teks (UI/UX Brief 3.2). */
export function StatusBadge({ status, tone, label, className }: { status?: Status; tone?: Tone; label?: string; className?: string }) {
    const t = tone ?? status?.tone ?? 'neutral';
    const text = label ?? status?.label ?? '';

    return (
        <span
            className={cn(
                'inline-flex h-6 shrink-0 items-center rounded-full px-2.5 text-[12px] leading-none font-semibold whitespace-nowrap',
                TONES[t],
                status?.value === 'dibatalkan' && 'line-through',
                className,
            )}
        >
            {text}
        </span>
    );
}

export function InvoiceStatus({ status, overdue }: { status: Status; overdue?: boolean }) {
    return (
        <span className="inline-flex flex-wrap items-center gap-1">
            <StatusBadge status={status} />
            {overdue && <StatusBadge tone="danger" label="Terlambat" />}
        </span>
    );
}
