import { Link, router } from '@inertiajs/react';
import { Check, Loader2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import PayLayout from '@/layouts/pay-layout';
import { dateTime, methodLabel, rupiah } from '@/lib/format';

type Props = {
    token: string;
    paid: boolean;
    invoice: { number: string; period: string; total: number; paid_at: string | null; method: string | null };
};

/** Halaman selesai: polling status tiap 3 detik, maks. 2 menit (TRD 7.3). */
export default function PayDone({ token, paid, invoice }: Props) {
    const [timedOut, setTimedOut] = useState(false);

    useEffect(() => {
        if (paid) {
            return;
        }

        const started = Date.now();
        const interval = window.setInterval(async () => {
            if (Date.now() - started > 120_000) {
                window.clearInterval(interval);
                setTimedOut(true);

                return;
            }

            const res = await fetch(`/bayar/${token}/status`, { headers: { Accept: 'application/json' } });
            const data = (await res.json()) as { status: string };

            if (data.status === 'lunas' || data.status === 'gagal') {
                window.clearInterval(interval);
                router.reload();
            }
        }, 3000);

        return () => window.clearInterval(interval);
    }, [paid, token]);

    return (
        <PayLayout title={paid ? 'Pembayaran berhasil' : 'Mengonfirmasi pembayaran'}>
            <div className="rounded-3xl bg-surface p-8 text-center">
                {paid ? (
                    <>
                        <span className="mx-auto grid size-20 animate-check place-items-center rounded-full bg-success text-white">
                            <Check className="size-10" strokeWidth={3} />
                        </span>
                        <h1 className="mt-6 text-2xl font-semibold">Pembayaran berhasil</h1>
                        <p className="mt-2 text-[15px] text-ink-2">Terima kasih, tagihan {invoice.period} sudah lunas.</p>
                        <dl className="mt-6 space-y-2.5 rounded-2xl bg-ice p-5 text-left text-sm">
                            <Row label="Nomor tagihan" value={invoice.number} />
                            <Row label="Waktu bayar" value={dateTime(invoice.paid_at)} />
                            <Row label="Metode" value={methodLabel(invoice.method)} />
                            <Row label="Nominal" value={rupiah(invoice.total)} strong />
                        </dl>
                        <Button asChild className="mt-6 w-full" size="lg">
                            <Link href="/akun/tagihan">Lihat tagihan saya</Link>
                        </Button>
                    </>
                ) : (
                    <>
                        <Loader2 className="mx-auto size-12 animate-spin text-ink-2" strokeWidth={1.5} />
                        <h1 className="mt-6 text-xl font-semibold">Kami sedang mengonfirmasi pembayaran Anda…</h1>
                        <p className="mt-2 text-[15px] text-ink-2">
                            {timedOut
                                ? 'Konfirmasi memakan waktu lebih lama dari biasanya. Status tagihan akan diperbarui otomatis; Anda bisa menutup halaman ini.'
                                : 'Halaman ini akan diperbarui otomatis. Jangan tutup halaman ini.'}
                        </p>
                        <Button asChild variant="outline" className="mt-6">
                            <Link href={`/bayar/${token}`}>Kembali ke tagihan</Link>
                        </Button>
                    </>
                )}
            </div>
        </PayLayout>
    );
}

function Row({ label, value, strong }: { label: string; value: string; strong?: boolean }) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="text-ink-2">{label}</dt>
            <dd className={strong ? 'font-semibold tabular' : 'tabular'}>{value}</dd>
        </div>
    );
}
