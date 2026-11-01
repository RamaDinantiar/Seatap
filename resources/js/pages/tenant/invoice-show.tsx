import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, Printer } from 'lucide-react';
import { useState } from 'react';
import { InvoiceStatus, StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { date, dateTime, methodLabel, rupiah } from '@/lib/format';
import type { Invoice } from '@/types';

/** Detail tagihan; Bayar Sekarang menempel di bawah layar pada HP (UI/UX Brief 7.4). */
export default function InvoiceShow({ invoice }: { invoice: Invoice }) {
    const [paying, setPaying] = useState(false);

    return (
        <>
            <Head title={`Tagihan ${invoice.number}`} />
            <Link href="/akun/tagihan" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink print:hidden">
                <ChevronLeft className="size-4" /> Tagihan
            </Link>
            <article className="mt-4 rounded-2xl bg-surface p-6 md:p-8">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-sm text-ink-2">{invoice.number}</p>
                        <h1 className="mt-1 text-2xl font-semibold">{invoice.type.value === 'tambahan' ? 'Tagihan tambahan' : `Tagihan ${invoice.period}`}</h1>
                        <p className="text-[15px] text-ink-2">
                            {invoice.property} · Kamar {invoice.room}
                        </p>
                    </div>
                    <InvoiceStatus status={invoice.status} overdue={invoice.is_overdue} />
                </div>

                <dl className="mt-6 space-y-3 border-t border-line pt-5 text-[15px]">
                    {invoice.items.map((item) => (
                        <div key={item.description} className="flex justify-between gap-4">
                            <dt className="text-ink-2">{item.description}</dt>
                            <dd className="shrink-0 tabular">{rupiah(item.amount)}</dd>
                        </div>
                    ))}
                    <div className="flex justify-between border-t border-line pt-3 text-lg font-semibold">
                        <dt>Total</dt>
                        <dd className="tabular">{rupiah(invoice.total)}</dd>
                    </div>
                </dl>
                <dl className="mt-5 grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <dt className="text-ink-2">Terbit</dt>
                        <dd className="font-medium">{date(invoice.issue_date)}</dd>
                    </div>
                    <div>
                        <dt className="text-ink-2">Jatuh tempo</dt>
                        <dd className={invoice.is_overdue ? 'font-semibold text-danger' : 'font-medium'}>{date(invoice.due_date)}</dd>
                    </div>
                    {invoice.paid_at && (
                        <div>
                            <dt className="text-ink-2">Dibayar</dt>
                            <dd className="font-medium">{dateTime(invoice.paid_at)}</dd>
                        </div>
                    )}
                </dl>

                {invoice.payments.length > 0 && (
                    <section className="mt-6 border-t border-line pt-5">
                        <h2 className="text-base font-semibold">Riwayat percobaan bayar</h2>
                        <ul className="mt-3 space-y-2">
                            {invoice.payments.map((p) => (
                                <li key={p.id} className="flex items-center justify-between gap-3 text-sm">
                                    <span>
                                        {methodLabel(p.method)} · <span className="text-ink-2">{dateTime(p.paid_at ?? p.created_at)}</span>
                                    </span>
                                    <StatusBadge status={p.status} />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {invoice.status.value === 'lunas' && (
                    <Button variant="outline" className="mt-6 print:hidden" onClick={() => window.print()}>
                        <Printer /> Unduh bukti bayar
                    </Button>
                )}
            </article>

            {invoice.is_payable && (
                <div className="fixed inset-x-0 bottom-16 z-20 border-t border-line bg-surface p-4 md:static md:mt-4 md:rounded-2xl md:border-0 print:hidden">
                    <Button
                        size="lg"
                        className="w-full"
                        loading={paying}
                        onClick={() => {
                            setPaying(true);
                            router.post(`/akun/tagihan/${invoice.id}/bayar`, {}, { onFinish: () => setPaying(false) });
                        }}
                    >
                        Bayar Sekarang · {rupiah(invoice.total)}
                    </Button>
                </div>
            )}
        </>
    );
}
