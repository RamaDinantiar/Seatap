import { Head, useForm } from '@inertiajs/react';
import { FlaskConical } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { methodLabel, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';

const METHODS = ['QRIS', 'VA_BCA', 'VA_BNI', 'VA_BRI', 'VA_MANDIRI', 'OVO', 'DANA', 'SHOPEEPAY'];

/** Pengganti halaman checkout Xendit selama pengembangan. Tidak dipakai di produksi. */
export default function Simulate({ paymentId, status, amount, description, token }: { paymentId: string; status: string; amount: number; description: string; token: string }) {
    const form = useForm({ method: 'QRIS', outcome: 'berhasil' });

    return (
        <div className="min-h-screen bg-[#f3f6fb] px-4 py-10">
            <Head title="Checkout (simulasi)" />
            <div className="mx-auto max-w-md">
                <div className="mb-4 flex items-center gap-2 rounded-xl bg-warning-bg px-4 py-3 text-sm font-medium text-warning">
                    <FlaskConical className="size-4 shrink-0" /> Mode simulasi. Di produksi halaman ini adalah checkout Xendit.
                </div>
                <div className="rounded-2xl bg-white p-6 shadow-pop">
                    <p className="text-sm text-ink-2">{description}</p>
                    <p className="mt-2 font-display text-3xl font-semibold tabular">{rupiah(amount)}</p>
                    {status !== 'pending' ? (
                        <p className="mt-6 text-sm">
                            Pembayaran ini sudah diproses.{' '}
                            <a className="underline" href={`/bayar/${token}/selesai`}>
                                Lihat status
                            </a>
                        </p>
                    ) : (
                        <form
                            className="mt-6 grid gap-5"
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(`/simulasi-bayar/${paymentId}`);
                            }}
                        >
                            <fieldset>
                                <legend className="text-sm font-semibold">Pilih metode</legend>
                                <div className="mt-3 grid grid-cols-2 gap-2">
                                    {METHODS.map((m) => (
                                        <button
                                            type="button"
                                            key={m}
                                            onClick={() => form.setData('method', m)}
                                            className={cn(
                                                'h-11 rounded-lg border text-sm font-semibold',
                                                form.data.method === m ? 'border-charcoal bg-charcoal text-white' : 'border-line hover:bg-ice',
                                            )}
                                        >
                                            {methodLabel(m)}
                                        </button>
                                    ))}
                                </div>
                            </fieldset>
                            <fieldset>
                                <legend className="text-sm font-semibold">Hasil simulasi</legend>
                                <div className="mt-3 flex gap-4 text-sm">
                                    <label className="flex items-center gap-2">
                                        <input
                                            type="radio"
                                            className="accent-charcoal"
                                            checked={form.data.outcome === 'berhasil'}
                                            onChange={() => form.setData('outcome', 'berhasil')}
                                        />{' '}
                                        Berhasil
                                    </label>
                                    <label className="flex items-center gap-2">
                                        <input type="radio" className="accent-charcoal" checked={form.data.outcome === 'gagal'} onChange={() => form.setData('outcome', 'gagal')} />{' '}
                                        Gagal
                                    </label>
                                </div>
                            </fieldset>
                            <Button type="submit" size="lg" loading={form.processing}>
                                Bayar {rupiah(amount)}
                            </Button>
                        </form>
                    )}
                </div>
            </div>
        </div>
    );
}
