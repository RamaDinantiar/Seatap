import { Link, useForm } from '@inertiajs/react';
import { CircleAlert, ShieldCheck } from 'lucide-react';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import PayLayout from '@/layouts/pay-layout';
import { date, dateTime, rupiah } from '@/lib/format';
import type { Status } from '@/types';

type Props = {
    valid: boolean;
    token: string;
    lastStatus: Status | null;
    invoice: {
        number: string;
        first_name: string;
        property: string;
        room: string;
        period: string;
        items: { description: string; amount: number }[];
        total: number;
        due_date: string;
        payable_until: string | null;
        status: Status;
        is_overdue: boolean;
    } | null;
};

/** Link bayar tanpa login, hanya data minimum (PRD PAY-02 KP2). */
export default function PayShow({ valid, token, lastStatus, invoice }: Props) {
    const form = useForm({});

    if (!valid || !invoice) {
        return (
            <PayLayout title="Link pembayaran">
                <div className="rounded-3xl bg-surface p-8 text-center">
                    <CircleAlert className="mx-auto size-10 text-ink-3" strokeWidth={1.5} />
                    <h1 className="mt-4 text-xl font-semibold">Link pembayaran ini sudah tidak berlaku.</h1>
                    <p className="mt-2 text-[15px] text-ink-2">Silakan masuk ke akun Anda atau hubungi pemilik kos.</p>
                    {lastStatus && (
                        <p className="mt-4 flex items-center justify-center gap-2 text-sm">
                            Status terakhir: <StatusBadge status={lastStatus} />
                        </p>
                    )}
                    <Button asChild className="mt-6">
                        <Link href="/masuk">Masuk ke Seatap</Link>
                    </Button>
                </div>
            </PayLayout>
        );
    }

    return (
        <PayLayout title={`Tagihan ${invoice.period}`}>
            <div className="overflow-hidden rounded-3xl bg-surface">
                <div className="p-6 md:p-8">
                    <p className="text-sm text-ink-2">Tagihan untuk {invoice.first_name}</p>
                    <h1 className="mt-1 text-2xl font-semibold">{invoice.property}</h1>
                    <p className="mt-1 text-[15px] text-ink-2">
                        Kamar {invoice.room} · {invoice.period}
                    </p>
                    <div className="mt-4 flex flex-wrap gap-1.5">
                        <StatusBadge status={invoice.status} />
                        {invoice.is_overdue && <StatusBadge tone="danger" label="Terlambat" />}
                    </div>

                    <dl className="mt-6 space-y-3 border-t border-line pt-5 text-[15px]">
                        {invoice.items.map((item) => (
                            <div key={item.description} className="flex justify-between gap-4">
                                <dt className="text-ink-2">{item.description}</dt>
                                <dd className="shrink-0 tabular">{rupiah(item.amount)}</dd>
                            </div>
                        ))}
                    </dl>
                    <div className="mt-5 flex items-end justify-between border-t border-line pt-5">
                        <div>
                            <p className="text-sm text-ink-2">Total</p>
                            <p className="font-display text-[32px] leading-tight font-semibold tabular">{rupiah(invoice.total)}</p>
                        </div>
                        <p className="text-right text-sm text-ink-2">
                            {invoice.payable_until ? 'Bayar sebelum' : 'Jatuh tempo'}
                            <br />
                            <span className="font-semibold text-ink">{invoice.payable_until ? dateTime(invoice.payable_until) : date(invoice.due_date)}</span>
                        </p>
                    </div>
                </div>
                <div className="bg-ice p-6 md:px-8">
                    <Button size="lg" className="h-[52px] w-full text-base" loading={form.processing} onClick={() => form.post(`/bayar/${token}`)}>
                        Bayar Sekarang
                    </Button>
                    <p className="mt-4 text-center text-[13px] text-ink-2">Metode pembayaran: QRIS, Virtual Account, e-wallet</p>
                    <div className="mt-3 flex flex-wrap justify-center gap-1.5">
                        {['QRIS', 'BCA', 'BNI', 'BRI', 'Mandiri', 'OVO', 'DANA', 'ShopeePay'].map((m) => (
                            <span key={m} className="rounded-md bg-surface px-2 py-1 text-[11px] font-semibold text-ink-2">
                                {m}
                            </span>
                        ))}
                    </div>
                    <p className="mt-4 flex items-center justify-center gap-1.5 text-[13px] text-ink-2">
                        <ShieldCheck className="size-4" /> Pembayaran diproses oleh Xendit.
                    </p>
                </div>
            </div>
            <p className="mt-6 text-center text-sm">
                <Link href="/masuk" className="text-ink-2 underline underline-offset-4 hover:text-ink">
                    Masuk untuk melihat riwayat tagihan
                </Link>
            </p>
        </PayLayout>
    );
}
