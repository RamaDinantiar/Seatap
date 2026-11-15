import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Penanda langkah pendaftaran. `current` dimulai dari 0. Langkah sebelum `current` selesai, langkah `current` aktif.
 * `compact`: hanya batang progres dan teks "Langkah x dari n" (dipakai di formulir daftar yang padat).
 */
export function Stepper({ steps, current, compact = false, className }: { steps: string[]; current: number; compact?: boolean; className?: string }) {
    if (compact) {
        return (
            <div className={className}>
                <div className="flex gap-1.5" aria-hidden="true">
                    {steps.map((label, i) => (
                        <span key={label} className={cn('h-1 flex-1 rounded-full', i <= current ? 'bg-charcoal' : 'bg-[#d4d7d9]')} />
                    ))}
                </div>
                <p className="mt-1.5 text-center text-[13px] font-semibold text-ink-2">
                    Langkah {current + 1} dari {steps.length} · {steps[current]}
                </p>
            </div>
        );
    }

    return (
        <nav aria-label="Langkah pendaftaran" className={className}>
            <ol className="flex items-center gap-2">
                {steps.map((label, i) => {
                    const done = i < current;
                    const active = i === current;

                    return (
                        <li key={label} className="flex min-w-0 flex-1 items-center gap-2" aria-current={active ? 'step' : undefined}>
                            <span
                                className={cn(
                                    'grid size-7 shrink-0 place-items-center rounded-full text-[13px] font-semibold',
                                    done && 'bg-charcoal text-smoke',
                                    active && 'bg-charcoal text-smoke ring-4 ring-charcoal/15',
                                    !done && !active && 'bg-[#e3e6e8] text-ink-2',
                                )}
                            >
                                {done ? <Check className="size-4" aria-hidden="true" /> : i + 1}
                                <span className="sr-only">{done ? ' (selesai)' : active ? ' (langkah sekarang)' : ''}</span>
                            </span>
                            <span className={cn('truncate text-[13px]', active ? 'font-semibold text-ink' : 'text-ink-2 max-sm:sr-only')}>{label}</span>
                            {i < steps.length - 1 && <span className={cn('h-px flex-1', done ? 'bg-charcoal' : 'bg-[#d4d7d9]')} aria-hidden="true" />}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
