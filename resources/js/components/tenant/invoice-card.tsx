import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { InvoiceStatus } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { date, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Invoice } from '@/types';

/** Kartu tagihan: periode, kamar, total, jatuh tempo, status, Bayar Sekarang (UI/UX Brief 4). */
export function InvoiceCard({ invoice, prominent = false }: { invoice: Invoice; prominent?: boolean }) {
    const [paying, setPaying] = useState(false);

    const pay = () => {
        setPaying(true);
        router.post(`/akun/tagihan/${invoice.id}/bayar`, {}, { onFinish: () => setPaying(false) });
    };

    return (
        <article className={cn('rounded-2xl bg-surface p-5', prominent && 'p-6 ring-1 ring-charcoal/10')}>
            <Link href={`/akun/tagihan/${invoice.id}`} className="block">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <p className="text-sm text-ink-2">
                            {invoice.type.value === 'tambahan' ? 'Tagihan tambahan' : `Tagihan ${invoice.period}`}
                            {invoice.room && ` · Kamar ${invoice.room}`}
                        </p>
                        <p className={cn('mt-1 font-display font-semibold tabular', prominent ? 'text-[32px] leading-tight' : 'text-2xl')}>{rupiah(invoice.total)}</p>
                    </div>
                    <InvoiceStatus status={invoice.status} overdue={invoice.is_overdue} />
                </div>
                <p className={cn('mt-2 text-sm', invoice.is_overdue ? 'font-semibold text-danger' : 'text-ink-2')}>
                    {invoice.status.value === 'lunas' ? `Dibayar ${date(invoice.paid_at)}` : `Jatuh tempo ${date(invoice.due_date)}`}
                </p>
            </Link>
            {invoice.is_payable && (
                <Button size="lg" className="mt-5 w-full" loading={paying} onClick={pay}>
                    Bayar Sekarang
                </Button>
            )}
        </article>
    );
}
