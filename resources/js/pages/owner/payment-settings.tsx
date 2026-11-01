import { Head, useForm } from '@inertiajs/react';
import { BadgeCheck, CircleDashed, ExternalLink, Info, MailCheck, RefreshCw } from 'lucide-react';
import { PageHeader, Panel } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { methodLabel } from '@/lib/format';
import type { Tone } from '@/types';

const KYC: Record<string, { label: string; tone: Tone }> = {
    belum_dibuat: { label: 'Belum dibuat', tone: 'neutral' },
    menunggu_verifikasi: { label: 'Menunggu verifikasi', tone: 'warning' },
    aktif: { label: 'Aktif', tone: 'success' },
    ditolak: { label: 'Bermasalah', tone: 'danger' },
    ditangguhkan: { label: 'Bermasalah', tone: 'danger' },
};

/** Status sub-akun pembayaran xenPlatform (PRD PAY-03, UI/UX Brief 6.10). */
type Props = {
    kycStatus: string;
    subAccountId: string | null;
    methods: string[];
    mode: 'xenplatform' | 'simulasi';
    email: string | null;
};

export default function PaymentSettings({ kycStatus, subAccountId, methods, mode, email }: Props) {
    const status = KYC[kycStatus] ?? KYC.belum_dibuat;
    const active = kycStatus === 'aktif';
    const activate = useForm({});
    const refresh = useForm({});
    const error = (activate.errors as Record<string, string>).account;

    return (
        <>
            <Head title="Pembayaran online" />
            <PageHeader title="Pembayaran online" description="Pembayaran penghuni masuk langsung ke sub-akun Xendit milik Anda. Seatap tidak menampung dana." />
            <div className="grid gap-4 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                <Panel title="Status sub-akun" action={<StatusBadge tone={status.tone} label={status.label} />}>
                    {active ? (
                        <div className="flex items-start gap-3">
                            <BadgeCheck className="size-6 shrink-0 text-success" />
                            <div>
                                <p className="font-semibold">Pembayaran online sudah aktif.</p>
                                <p className="mt-1 text-sm text-ink-2">Penghuni dapat membayar tagihan lewat QRIS, Virtual Account, dan e-wallet. ID sub-akun: {subAccountId}</p>
                            </div>
                        </div>
                    ) : subAccountId ? (
                        <div className="flex items-start gap-3">
                            <MailCheck className="size-6 shrink-0 text-warning" />
                            <div>
                                <p className="font-semibold">
                                    {kycStatus === 'ditangguhkan' || kycStatus === 'ditolak' ? 'Sub-akun Anda bermasalah.' : 'Lanjutkan verifikasi di Xendit.'}
                                </p>
                                <p className="mt-1 text-sm text-ink-2">
                                    {kycStatus === 'ditangguhkan' || kycStatus === 'ditolak'
                                        ? 'Buka dashboard Xendit atau hubungi Seatap untuk mengetahui penyebabnya.'
                                        : `Xendit sudah mengirim undangan ke ${email ?? 'email Anda'}. Lengkapi data diri/usaha dan rekening pencairan di sana. Status di sini diperbarui otomatis setiap jam.`}
                                </p>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    className="mt-3"
                                    loading={refresh.processing}
                                    onClick={() => refresh.post('/pemilik/pembayaran/perbarui', { preserveScroll: true })}
                                >
                                    <RefreshCw /> Perbarui status
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <ol className="space-y-3 text-sm">
                            {[
                                'Tekan Aktifkan Pembayaran Online.',
                                'Buka email undangan dari Xendit, lalu lengkapi data diri/usaha dan rekening pencairan.',
                                'Tunggu verifikasi selesai. Status diperbarui otomatis setiap jam.',
                            ].map((s) => (
                                <li key={s} className="flex items-start gap-3">
                                    <CircleDashed className="mt-0.5 size-4 shrink-0 text-ink-3" /> {s}
                                </li>
                            ))}
                            <Button className="mt-2" loading={activate.processing} onClick={() => activate.post('/pemilik/pembayaran/aktifkan', { preserveScroll: true })}>
                                Aktifkan Pembayaran Online
                            </Button>
                            {error && <p className="text-sm text-danger">{error}</p>}
                        </ol>
                    )}
                    {mode === 'simulasi' && (
                        <p className="mt-5 flex items-start gap-2 rounded-xl bg-warning-bg p-4 text-[13px] text-warning">
                            <Info className="mt-0.5 size-4 shrink-0" /> Mode simulasi: belum tersambung ke xenPlatform, jadi akun langsung dianggap aktif dan tidak ada dana
                            sungguhan.
                        </p>
                    )}
                    <h3 className="mt-6 text-sm font-semibold">Metode pembayaran aktif</h3>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {methods.length ? (
                            methods.map((m) => (
                                <span key={m} className="rounded-full bg-ice px-3 py-1.5 text-[13px] font-semibold">
                                    {methodLabel(m)}
                                </span>
                            ))
                        ) : (
                            <span className="text-sm text-ink-2">Belum ada.</span>
                        )}
                    </div>
                </Panel>
                <Panel title="Penarikan dana & biaya">
                    <p className="text-sm">
                        Dana dari penghuni masuk ke saldo sub-akun Xendit Anda. Penarikan ke rekening dilakukan melalui dashboard Xendit atau pencairan otomatis.
                    </p>
                    <Button variant="outline" className="mt-4" asChild>
                        <a href="https://dashboard.xendit.co" target="_blank" rel="noopener noreferrer">
                            <ExternalLink /> Buka dashboard Xendit
                        </a>
                    </Button>
                    <p className="mt-5 flex items-start gap-2 rounded-xl bg-ice p-4 text-[13px] text-ink-2">
                        <Info className="mt-0.5 size-4 shrink-0" /> Biaya transaksi payment gateway ditanggung pemilik dan dipotong dari dana yang diterima.
                    </p>
                </Panel>
            </div>
        </>
    );
}
