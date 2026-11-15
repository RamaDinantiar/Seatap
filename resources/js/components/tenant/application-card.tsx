import { Link, router } from '@inertiajs/react';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { cycleLabel, date, dateTime, remaining, rupiah } from '@/lib/format';
import type { Application } from '@/types';

const REJECTION: Record<string, string> = {
    kamar_tidak_tersedia: 'Kamar sudah tidak tersedia',
    tidak_sesuai_kriteria: 'Tidak sesuai kriteria pemilik',
    lainnya: 'Alasan lain',
};

export function ApplicationCard({ application }: { application: Application }) {
    const a = application;
    const active = a.status.value === 'diajukan' || a.status.value === 'disetujui';

    return (
        <article className="rounded-2xl bg-surface p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <Link href={`/kos/${a.property_slug}`} className="-my-2 inline-block py-2 font-semibold hover:underline">
                        {a.property}
                    </Link>
                    <p className="text-sm text-ink-2">
                        {a.room_type}
                        {a.room && ` · Kamar ${a.room}`}
                    </p>
                </div>
                <StatusBadge status={a.status} />
            </div>
            <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt className="text-ink-2">Mulai sewa</dt>
                    <dd className="font-medium">{date(a.move_in_date)}</dd>
                </div>
                <div>
                    <dt className="text-ink-2">Pembayaran</dt>
                    <dd className="font-medium">{cycleLabel(a.cycle_months)}</dd>
                </div>
            </dl>

            {a.status.value === 'diajukan' && (
                <p className="mt-4 rounded-xl bg-info-bg px-4 py-3 text-sm text-info">Menunggu tanggapan pemilik, {remaining(a.response_deadline_at)}.</p>
            )}
            {a.status.value === 'disetujui' && a.payment_deadline_at && (
                <div className="mt-4 rounded-xl bg-warning-bg p-4">
                    <p className="text-sm font-semibold text-warning">Disetujui · Bayar sebelum {dateTime(a.payment_deadline_at)}</p>
                    <p className="mt-1 text-sm text-ink">Tagihan pertama {rupiah(a.rent + a.deposit)} (sewa + deposit).</p>
                    {a.pay_url && (
                        <Button asChild className="mt-3 w-full" size="lg">
                            <a href={a.pay_url}>Bayar Sekarang</a>
                        </Button>
                    )}
                </div>
            )}
            {a.status.value === 'ditolak' && (
                <p className="mt-4 rounded-xl bg-ice px-4 py-3 text-sm text-ink-2">
                    Mohon maaf, pengajuan Anda belum dapat disetujui oleh pemilik{a.rejection_reason ? ` (${REJECTION[a.rejection_reason]})` : ''}. Masih banyak kos lain yang
                    tersedia di sekitar lokasi ini.
                </p>
            )}
            {active && (
                <button
                    type="button"
                    className="mt-1 inline-flex min-h-10 items-center text-sm font-semibold text-ink-2 underline-offset-4 hover:text-danger hover:underline"
                    onClick={() => confirm('Batalkan pengajuan ini?') && router.post(`/akun/pengajuan/${a.id}/batal`, {}, { preserveScroll: true })}
                >
                    Batalkan pengajuan
                </button>
            )}
        </article>
    );
}
