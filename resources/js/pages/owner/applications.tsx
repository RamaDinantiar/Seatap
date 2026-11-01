import { Head, router, useForm } from '@inertiajs/react';
import { ClipboardList, Clock } from 'lucide-react';
import { useState } from 'react';
import { Tabs } from '@/components/owner/filters';
import { EmptyState } from '@/components/shared/empty-state';
import { Field } from '@/components/shared/field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { NativeSelect, Textarea } from '@/components/ui/input';
import { cycleLabel, date, dateTime, relative, remaining, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Status } from '@/types';

type App = {
    id: string;
    number: string;
    status: Status;
    applicant: { name: string; gender: string | null; occupation: string | null; institution: string | null; phone_masked: string };
    property: string;
    room_type: string;
    room_type_id: string;
    room: string | null;
    move_in_date: string;
    cycle_months: number;
    rent: number;
    deposit: number;
    message: string | null;
    response_deadline_at: string;
    payment_deadline_at: string | null;
    created_at: string;
    available_rooms: { id: string; number: string; floor: number | null }[];
};

const TABS = [
    { value: 'baru', label: 'Baru', key: ['diajukan'] },
    { value: 'menunggu', label: 'Menunggu pembayaran', key: ['disetujui'] },
    { value: 'selesai', label: 'Selesai', key: ['selesai'] },
    { value: 'lainnya', label: 'Lainnya', key: ['ditolak', 'dibatalkan', 'kedaluwarsa'] },
];

/** Pengajuan sewa (PRD SEWA-02, UI/UX Brief 6.4). */
export default function Applications({ tab, counts, applications }: { tab: string; counts: Record<string, number>; applications: App[] }) {
    const [approving, setApproving] = useState<App | null>(null);
    const [rejecting, setRejecting] = useState<App | null>(null);

    return (
        <>
            <Head title="Pengajuan sewa" />
            <PageHeader title="Pengajuan sewa" description="Tanggapi pengajuan dalam 3 × 24 jam agar tidak kedaluwarsa." />
            <Tabs
                tabs={TABS.map((t) => ({ value: t.value, label: t.label, count: t.key.reduce((s, k) => s + (counts[k] ?? 0), 0) }))}
                value={tab}
                onChange={(v) => router.get('/pemilik/pengajuan', { tab: v }, { preserveState: true })}
            />
            <div className="mt-5 grid gap-4 xl:grid-cols-2">
                {applications.map((a) => (
                    <article key={a.id} className="rounded-2xl bg-surface p-5 md:p-6">
                        <div className="flex items-start justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <span className="grid size-11 place-items-center rounded-full bg-ice font-semibold">{a.applicant.name.charAt(0)}</span>
                                <div>
                                    <h2 className="font-semibold">{a.applicant.name}</h2>
                                    <p className="text-sm text-ink-2">{[a.applicant.gender, a.applicant.occupation, a.applicant.institution].filter(Boolean).join(' · ')}</p>
                                </div>
                            </div>
                            <StatusBadge status={a.status} />
                        </div>
                        <dl className="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-4">
                            <Item label="Properti" value={a.property} />
                            <Item label="Tipe kamar" value={a.room_type + (a.room ? ` · Kamar ${a.room}` : '')} />
                            <Item label="Mulai sewa" value={date(a.move_in_date)} />
                            <Item label="Durasi" value={cycleLabel(a.cycle_months)} />
                        </dl>
                        {a.message && <p className="mt-4 rounded-xl bg-ice px-4 py-3 text-sm">"{a.message}"</p>}
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                            <p className={cn('flex items-center gap-1.5 text-[13px]', a.status.value === 'diajukan' ? 'font-semibold text-warning' : 'text-ink-2')}>
                                <Clock className="size-4" />
                                {a.status.value === 'diajukan' && `Masuk ${relative(a.created_at)} · ${remaining(a.response_deadline_at)} untuk menanggapi`}
                                {a.status.value === 'disetujui' && a.payment_deadline_at && `Batas bayar ${dateTime(a.payment_deadline_at)}`}
                                {!['diajukan', 'disetujui'].includes(a.status.value) && `Diajukan ${date(a.created_at)}`}
                            </p>
                            {a.status.value === 'diajukan' && (
                                <div className="flex gap-2">
                                    <Button variant="outline" onClick={() => setRejecting(a)}>
                                        Tolak
                                    </Button>
                                    <Button onClick={() => setApproving(a)}>Setujui</Button>
                                </div>
                            )}
                        </div>
                    </article>
                ))}
            </div>
            {applications.length === 0 && (
                <EmptyState icon={<ClipboardList />} className="mt-4 bg-surface">
                    Belum ada pengajuan sewa. Pastikan properti Anda sudah aktif agar tampil di pencarian.
                </EmptyState>
            )}
            <ApproveDialog app={approving} onClose={() => setApproving(null)} />
            <RejectDialog app={rejecting} onClose={() => setRejecting(null)} />
        </>
    );
}

function Item({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-[13px] text-ink-2">{label}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

function ApproveDialog({ app, onClose }: { app: App | null; onClose: () => void }) {
    const form = useForm({ room_id: '', hold_hours: 24 });

    return (
        <Dialog open={!!app} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                {app && (
                    <>
                        <DialogTitle className="font-display text-xl font-semibold">Setujui pengajuan {app.applicant.name}</DialogTitle>
                        <DialogDescription>Kamar yang dipilih akan berstatus Dipesan sampai tagihan pertama dibayar.</DialogDescription>
                        <form
                            className="grid gap-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(`/pemilik/pengajuan/${app.id}/setujui`, { preserveScroll: true, onSuccess: onClose });
                            }}
                        >
                            <Field label={`Pilih nomor kamar (${app.room_type})`} error={form.errors.room_id}>
                                {app.available_rooms.length ? (
                                    <div className="flex flex-wrap gap-2">
                                        {app.available_rooms.map((r) => (
                                            <button
                                                type="button"
                                                key={r.id}
                                                onClick={() => form.setData('room_id', r.id)}
                                                className={cn(
                                                    'h-11 min-w-14 rounded-xl border px-3 font-semibold',
                                                    form.data.room_id === r.id ? 'border-charcoal bg-charcoal text-smoke' : 'border-line hover:border-line-strong',
                                                )}
                                            >
                                                {r.number}
                                            </button>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="text-sm text-danger">Tidak ada kamar Tersedia pada tipe ini.</p>
                                )}
                            </Field>
                            <Field label="Batas bayar tagihan pertama" error={form.errors.hold_hours}>
                                <NativeSelect value={form.data.hold_hours} onChange={(e) => form.setData('hold_hours', Number(e.target.value))}>
                                    {[6, 12, 24, 48, 72].map((h) => (
                                        <option key={h} value={h}>
                                            {h} jam
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <dl className="space-y-2 rounded-xl bg-ice p-4 text-sm">
                                <div className="flex justify-between">
                                    <dt>Sewa {cycleLabel(app.cycle_months).toLowerCase()}</dt>
                                    <dd className="tabular">{rupiah(app.rent)}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt>Deposit</dt>
                                    <dd className="tabular">{rupiah(app.deposit)}</dd>
                                </div>
                                <div className="flex justify-between border-t border-line pt-2 font-semibold">
                                    <dt>Tagihan pertama</dt>
                                    <dd className="tabular">{rupiah(app.rent + app.deposit)}</dd>
                                </div>
                            </dl>
                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="outline" onClick={onClose}>
                                    Batal
                                </Button>
                                <Button type="submit" loading={form.processing} disabled={!form.data.room_id}>
                                    Setujui & kirim tagihan
                                </Button>
                            </div>
                        </form>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

function RejectDialog({ app, onClose }: { app: App | null; onClose: () => void }) {
    const form = useForm({ reason: 'kamar_tidak_tersedia', note: '' });

    return (
        <Dialog open={!!app} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                {app && (
                    <>
                        <DialogTitle className="font-display text-xl font-semibold">Tolak pengajuan {app.applicant.name}?</DialogTitle>
                        <form
                            className="grid gap-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(`/pemilik/pengajuan/${app.id}/tolak`, { preserveScroll: true, onSuccess: onClose });
                            }}
                        >
                            <Field label="Alasan" error={form.errors.reason}>
                                <NativeSelect value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)}>
                                    <option value="kamar_tidak_tersedia">Kamar sudah tidak tersedia</option>
                                    <option value="tidak_sesuai_kriteria">Tidak sesuai kriteria</option>
                                    <option value="lainnya">Lainnya</option>
                                </NativeSelect>
                            </Field>
                            <Field label="Catatan (opsional)">
                                <Textarea value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} className="min-h-20" />
                            </Field>
                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="outline" onClick={onClose}>
                                    Batal
                                </Button>
                                <Button type="submit" variant="destructive" loading={form.processing}>
                                    Tolak pengajuan
                                </Button>
                            </div>
                        </form>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
