import { Head, Link } from '@inertiajs/react';
import { ChevronLeft, History } from 'lucide-react';
import { EmptyState } from '@/components/shared/empty-state';
import { StatusBadge } from '@/components/shared/status-badge';
import { dateTime, methodLabel, rupiah } from '@/lib/format';
import type { Status } from '@/types';

type Row = { id: string; invoice_id: string; invoice_number: string; period: string; method: string | null; channel: string; amount: number; status: Status; at: string };

/** Riwayat transaksi (PRD TEN-03 KP2). */
export default function TenantHistory({ payments }: { payments: Row[] }) {
    return (
        <>
            <Head title="Riwayat transaksi" />
            <Link href="/akun/tagihan" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
                <ChevronLeft className="size-4" /> Tagihan
            </Link>
            <h1 className="mt-3 text-[28px] font-semibold">Riwayat transaksi</h1>
            <ul className="mt-5 divide-y divide-line overflow-hidden rounded-2xl bg-surface">
                {payments.map((p) => (
                    <li key={p.id}>
                        <Link href={`/akun/tagihan/${p.invoice_id}`} className="flex items-center justify-between gap-4 p-4 hover:bg-ice/60">
                            <div className="min-w-0">
                                <p className="font-semibold">{p.period}</p>
                                <p className="text-sm text-ink-2">
                                    {methodLabel(p.method)} · {dateTime(p.at)}
                                </p>
                            </div>
                            <div className="flex flex-col items-end gap-1">
                                <span className="font-semibold tabular">{rupiah(p.amount)}</span>
                                <StatusBadge status={p.status} />
                            </div>
                        </Link>
                    </li>
                ))}
            </ul>
            {payments.length === 0 && (
                <EmptyState icon={<History />} className="bg-surface">
                    Belum ada transaksi.
                </EmptyState>
            )}
        </>
    );
}
