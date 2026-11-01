import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowRightLeft, CalendarRange, ChevronDown, ChevronLeft, Copy, MessageCircle, Send, Tag } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Tabs } from '@/components/owner/filters';
import { Field, MoneyInput } from '@/components/shared/field';
import { Panel } from '@/components/shared/page-header';
import { InvoiceStatus, StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input, NativeSelect, Textarea } from '@/components/ui/input';
import { cycleLabel, date, relative, rupiah } from '@/lib/format';
import type { Complaint, Invoice, Tenancy } from '@/types';
import type { AvailableRoom } from './create';

type RateChange = { id: string; rent_amount: number; effective_from: string; is_upcoming: boolean };
type InvitationState = { status: 'menunggu' | 'kedaluwarsa' | 'belum'; expires_at: string; last_sent_at: string; send_count: number };
type Action = 'akhiri' | 'tarif' | 'masa' | 'pindah' | null;

type Props = {
    tenancy: Tenancy;
    profile: Record<string, string | null> | null;
    personalDataHidden: boolean;
    invoices: Invoice[];
    complaints: Complaint[];
    history: Tenancy[];
    rateChanges: RateChange[];
    rateOptions: string[];
    availableRooms: AvailableRoom[];
    invitation: InvitationState | null;
    inviteLink: string | null;
};

/** Detail penghuni: Ringkasan · Tagihan · Keluhan · Histori hunian · Data pribadi (UI/UX Brief 6.5). */
export default function TenantShow({
    tenancy,
    profile,
    personalDataHidden,
    invoices,
    complaints,
    history,
    rateChanges,
    rateOptions,
    availableRooms,
    invitation,
    inviteLink,
}: Props) {
    const [tab, setTab] = useState('ringkasan');
    const [action, setAction] = useState<Action>(null);
    const t = tenancy;
    const close = () => setAction(null);
    const upcoming = rateChanges.find((c) => c.is_upcoming);

    return (
        <>
            <Head title={t.tenant?.name ?? 'Penghuni'} />
            <Link href="/pemilik/penghuni" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
                <ChevronLeft className="size-4" /> Penghuni
            </Link>
            <div className="mt-3 mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div className="flex items-center gap-4">
                    <span className="grid size-14 place-items-center rounded-full bg-charcoal text-xl font-semibold text-smoke">{t.tenant?.name.charAt(0)}</span>
                    <div>
                        <div className="flex items-center gap-3">
                            <h1 className="text-[26px] font-semibold md:text-[30px]">{t.tenant?.name}</h1>
                            <StatusBadge status={t.status} />
                        </div>
                        <p className="text-[15px] text-ink-2">
                            Kamar {t.room?.number} · {t.room?.type} · {t.property?.name}
                        </p>
                    </div>
                </div>
                <div className="flex flex-wrap gap-2">
                    {t.tenant?.whatsapp_url && (
                        <Button asChild variant="outline">
                            <a href={t.tenant.whatsapp_url} target="_blank" rel="noopener noreferrer">
                                <MessageCircle /> WhatsApp
                            </a>
                        </Button>
                    )}
                    {t.status.value !== 'berakhir' && (
                        <>
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button variant="outline">
                                        Kelola sewa <ChevronDown />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" className="min-w-52">
                                    <DropdownMenuItem onSelect={() => setAction('tarif')}>
                                        <Tag /> Ubah tarif
                                    </DropdownMenuItem>
                                    <DropdownMenuItem onSelect={() => setAction('masa')}>
                                        <CalendarRange /> Perpanjang / ubah masa sewa
                                    </DropdownMenuItem>
                                    <DropdownMenuItem onSelect={() => setAction('pindah')}>
                                        <ArrowRightLeft /> Pindah kamar
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                            <Button variant="destructive" onClick={() => setAction('akhiri')}>
                                Akhiri sewa
                            </Button>
                        </>
                    )}
                </div>
            </div>

            {invitation && t.status.value !== 'berakhir' && <InvitationBanner tenancy={t} invitation={invitation} link={inviteLink} />}

            <Tabs
                tabs={[
                    { value: 'ringkasan', label: 'Ringkasan' },
                    { value: 'tagihan', label: 'Tagihan', count: invoices.length },
                    { value: 'keluhan', label: 'Keluhan', count: complaints.length },
                    { value: 'histori', label: 'Histori hunian' },
                    { value: 'pribadi', label: 'Data pribadi' },
                ]}
                value={tab}
                onChange={setTab}
            />

            <div className="mt-4">
                {tab === 'ringkasan' && (
                    <Panel>
                        <dl className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {[
                                ['Mulai sewa', date(t.start_date)],
                                ['Berakhir', t.end_date ? date(t.end_date) : 'Berjalan'],
                                ['Tarif', `${rupiah(t.rent_amount)}/bulan`],
                                ...(upcoming ? [['Tarif baru', `${rupiah(upcoming.rent_amount)}/bulan mulai ${date(upcoming.effective_from)}`]] : []),
                                ['Siklus tagihan', cycleLabel(t.cycle_months)],
                                ['Deposit', `${rupiah(t.deposit_amount)} · ${t.deposit_status}`],
                                ['Tagihan berikutnya', date(t.next_period_start)],
                                ['Nomor WhatsApp', t.tenant?.phone_masked || '–'],
                                ['Email', t.tenant?.email ?? '–'],
                            ].map(([k, v]) => (
                                <div key={k}>
                                    <dt className="text-[13px] text-ink-2">{k}</dt>
                                    <dd className="mt-0.5 font-semibold">{v}</dd>
                                </div>
                            ))}
                        </dl>
                    </Panel>
                )}
                {tab === 'tagihan' && (
                    <Panel>
                        <ul className="divide-y divide-line">
                            {invoices.map((inv) => (
                                <li key={inv.id} className="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                    <div>
                                        <p className="font-semibold">{inv.period}</p>
                                        <p className="text-[13px] text-ink-2">
                                            {inv.number} · jatuh tempo {date(inv.due_date)}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="font-semibold tabular">{rupiah(inv.total)}</span>
                                        <InvoiceStatus status={inv.status} overdue={inv.is_overdue} />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                )}
                {tab === 'keluhan' && (
                    <Panel>
                        {complaints.length ? (
                            <ul className="divide-y divide-line">
                                {complaints.map((c) => (
                                    <li key={c.id} className="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                        <div>
                                            <p className="font-semibold">{c.title}</p>
                                            <p className="text-[13px] text-ink-2">
                                                {c.category.label} · {relative(c.created_at)}
                                            </p>
                                        </div>
                                        <StatusBadge status={c.status} />
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="text-sm text-ink-2">Belum ada keluhan.</p>
                        )}
                    </Panel>
                )}
                {tab === 'histori' && (
                    <Panel>
                        <ol className="relative space-y-4 border-l border-line pl-6">
                            {history.map((h) => (
                                <li key={h.id} className="relative">
                                    <span className="absolute top-1.5 -left-[29px] size-2.5 rounded-full bg-charcoal ring-4 ring-surface" />
                                    <p className="font-semibold">
                                        Kamar {h.room?.number} · {h.property?.name}
                                    </p>
                                    <p className="text-sm text-ink-2">
                                        {date(h.start_date)} – {h.end_date ? date(h.end_date) : 'sekarang'} · {rupiah(h.rent_amount)}/bulan
                                    </p>
                                    <StatusBadge status={h.status} className="mt-1" />
                                </li>
                            ))}
                        </ol>
                    </Panel>
                )}
                {tab === 'pribadi' && (
                    <Panel>
                        <p className="mb-4 rounded-xl bg-ice px-4 py-3 text-[13px] text-ink-2">
                            Data pribadi disimpan terenkripsi dan hanya dapat dilihat selama penghunian aktif dan 12 bulan setelah berakhir.
                        </p>
                        {personalDataHidden || !profile ? (
                            <p className="text-sm text-ink-2">
                                Masa simpan sudah lewat: sewa ini berakhir lebih dari 12 bulan lalu, sehingga kontak dan data pribadi penghuni tidak ditampilkan lagi. Riwayat sewa
                                dan tagihan tetap tersedia.
                            </p>
                        ) : (
                            <dl className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {[
                                    ['Jenis kelamin', profile.gender],
                                    ['Pekerjaan', profile.occupation],
                                    ['Kampus / kantor', profile.institution],
                                    ['Kontak darurat', profile.emergency_contact_name],
                                    ['Nomor kontak darurat', profile.emergency_contact_phone],
                                    ['Hubungan', profile.emergency_contact_relation],
                                ].map(([k, v]) => (
                                    <div key={k}>
                                        <dt className="text-[13px] text-ink-2">{k}</dt>
                                        <dd className="mt-0.5 font-semibold">{v || '–'}</dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                    </Panel>
                )}
            </div>

            <EndDialog tenancy={t} open={action === 'akhiri'} onClose={close} />
            <RateDialog tenancy={t} options={rateOptions} open={action === 'tarif'} onClose={close} />
            <TermDialog tenancy={t} open={action === 'masa'} onClose={close} />
            <MoveDialog tenancy={t} rooms={availableRooms} open={action === 'pindah'} onClose={close} />
        </>
    );
}

function EndDialog({ tenancy, open, onClose }: { tenancy: Tenancy; open: boolean; onClose: () => void }) {
    const today = new Date().toISOString().slice(0, 10);
    const form = useForm({ end_date: today, reason: 'masa_sewa_habis', note: '' });

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Akhiri sewa Kamar {tenancy.room?.number}?</DialogTitle>
                <DialogDescription>
                    Penghunian {tenancy.tenant?.name} berakhir pada {date(form.data.end_date)}. Tagihan setelah tanggal tersebut akan dibatalkan.
                </DialogDescription>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/pemilik/penghuni/${tenancy.id}/akhiri`, { onSuccess: onClose });
                    }}
                >
                    <Field label="Tanggal berakhir" error={form.errors.end_date}>
                        <Input type="date" value={form.data.end_date} min={tenancy.start_date} onChange={(e) => form.setData('end_date', e.target.value)} />
                    </Field>
                    <Field label="Alasan" error={form.errors.reason}>
                        <NativeSelect value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)}>
                            <option value="masa_sewa_habis">Masa sewa habis</option>
                            <option value="pindah_kos">Pindah kos</option>
                            <option value="pelanggaran">Pelanggaran peraturan</option>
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
                            Akhiri sewa
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Penghuni belum mengaktifkan akun (PRD AUTH-04). WhatsApp belum tersambung, jadi pemilik membagikan link sendiri. */
function InvitationBanner({ tenancy, invitation, link }: { tenancy: Tenancy; invitation: InvitationState; link: string | null }) {
    const [sending, setSending] = useState(false);
    const phone = tenancy.tenant?.phone?.replace('+', '');
    const message = link
        ? `Halo ${tenancy.tenant?.name}, Anda terdaftar sebagai penghuni Kamar ${tenancy.room?.number} di ${tenancy.property?.name} lewat Seatap. Aktifkan akun Anda di sini (berlaku 7 hari): ${link}`
        : '';

    return (
        <div className="mb-6 flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 md:flex-row md:items-center md:justify-between md:p-5">
            <div className="min-w-0">
                <p className="font-semibold">{invitation.status === 'kedaluwarsa' ? 'Link undangan sudah kedaluwarsa' : 'Penghuni belum mengaktifkan akun'}</p>
                <p className="text-sm text-ink-2">
                    {link
                        ? 'Kirim link ini ke penghuni. Link hanya ditampilkan sekali; buat link baru bila hilang.'
                        : invitation.status === 'menunggu'
                          ? `Link terakhir dibuat ${date(invitation.last_sent_at)}, berlaku sampai ${date(invitation.expires_at)}.`
                          : 'Buat link baru lalu kirimkan ke penghuni.'}
                </p>
                {link && <p className="mt-2 truncate rounded-lg bg-ice px-3 py-2 font-mono text-[13px]">{link}</p>}
            </div>
            <div className="flex shrink-0 flex-wrap gap-2">
                {link ? (
                    <>
                        <Button variant="outline" onClick={() => navigator.clipboard.writeText(link).then(() => toast.success('Link undangan disalin.'))}>
                            <Copy /> Salin link
                        </Button>
                        {phone && (
                            <Button asChild>
                                <a href={`https://wa.me/${phone}?text=${encodeURIComponent(message)}`} target="_blank" rel="noopener noreferrer">
                                    <MessageCircle /> Kirim via WhatsApp
                                </a>
                            </Button>
                        )}
                    </>
                ) : (
                    <Button
                        variant="outline"
                        loading={sending}
                        onClick={() =>
                            router.post(
                                `/pemilik/penghuni/${tenancy.id}/undangan`,
                                {},
                                { preserveScroll: true, onStart: () => setSending(true), onFinish: () => setSending(false) },
                            )
                        }
                    >
                        <Send /> {invitation.status === 'belum' ? 'Buat link undangan' : 'Kirim ulang undangan'}
                    </Button>
                )}
            </div>
        </div>
    );
}

function DialogActions({ onClose, processing, label, variant }: { onClose: () => void; processing: boolean; label: string; variant?: 'destructive' }) {
    return (
        <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" onClick={onClose}>
                Batal
            </Button>
            <Button type="submit" variant={variant} loading={processing}>
                {label}
            </Button>
        </div>
    );
}

/** Ubah tarif mulai periode tertentu; tagihan yang sudah terbit tidak berubah (PRD OWN-PROP KP6). */
function RateDialog({ tenancy, options, open, onClose }: { tenancy: Tenancy; options: string[]; open: boolean; onClose: () => void }) {
    const form = useForm({ rent_amount: tenancy.rent_amount as number | '', effective_from: options[0] ?? '' });

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Ubah tarif Kamar {tenancy.room?.number}</DialogTitle>
                <DialogDescription>Tarif sekarang {rupiah(tenancy.rent_amount)}/bulan. Tagihan yang sudah terbit tidak ikut berubah.</DialogDescription>
                {options.length === 0 ? (
                    <p className="text-sm text-ink-2">Tidak ada periode tagihan berikutnya sebelum sewa berakhir.</p>
                ) : (
                    <form
                        className="grid gap-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post(`/pemilik/penghuni/${tenancy.id}/tarif`, { preserveScroll: true, onSuccess: onClose });
                        }}
                    >
                        <Field label="Tarif baru per bulan" error={form.errors.rent_amount}>
                            <MoneyInput value={form.data.rent_amount} onChange={(v) => form.setData('rent_amount', v)} invalid={!!form.errors.rent_amount} />
                        </Field>
                        <Field label="Mulai berlaku untuk tagihan periode" error={form.errors.effective_from}>
                            <NativeSelect value={form.data.effective_from} onChange={(e) => form.setData('effective_from', e.target.value)}>
                                {options.map((d) => (
                                    <option key={d} value={d}>
                                        {date(d)}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        {tenancy.cycle_months > 1 && form.data.rent_amount !== '' && (
                            <p className="text-sm text-ink-2">
                                Tagihan {cycleLabel(tenancy.cycle_months).toLowerCase()} menjadi{' '}
                                <span className="font-semibold text-ink tabular">{rupiah(form.data.rent_amount * tenancy.cycle_months)}</span>.
                            </p>
                        )}
                        <DialogActions onClose={onClose} processing={form.processing} label="Simpan tarif" />
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}

/** Perpanjang sewa atau ubah tanggal berakhir (PRD OWN-TEN-02 KP5). */
function TermDialog({ tenancy, open, onClose }: { tenancy: Tenancy; open: boolean; onClose: () => void }) {
    const form = useForm({ end_date: tenancy.end_date ?? '' });
    const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10);

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Masa sewa Kamar {tenancy.room?.number}</DialogTitle>
                <DialogDescription>Mulai {date(tenancy.start_date)}. Bila tanggal berakhir dimajukan, tagihan belum lunas untuk periode sesudahnya dibatalkan.</DialogDescription>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform((d) => ({ end_date: d.end_date || null }));
                        form.patch(`/pemilik/penghuni/${tenancy.id}/masa-sewa`, { preserveScroll: true, onSuccess: onClose });
                    }}
                >
                    <Field label="Tanggal berakhir" hint="Kosongkan bila sewa berjalan terus tanpa tanggal berakhir." error={form.errors.end_date}>
                        <Input type="date" min={tomorrow} value={form.data.end_date} onChange={(e) => form.setData('end_date', e.target.value)} />
                    </Field>
                    {form.data.end_date && (
                        <button type="button" className="justify-self-start text-sm font-semibold underline underline-offset-4" onClick={() => form.setData('end_date', '')}>
                            Hapus tanggal berakhir
                        </button>
                    )}
                    <DialogActions onClose={onClose} processing={form.processing} label="Simpan" />
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Pindah kamar: penghunian lama berakhir, penghunian baru dimulai di tanggal yang sama (PRD OWN-TEN-02 KP4). */
function MoveDialog({ tenancy, rooms, open, onClose }: { tenancy: Tenancy; rooms: AvailableRoom[]; open: boolean; onClose: () => void }) {
    const today = new Date().toISOString().slice(0, 10);
    const form = useForm({ room_id: '', move_date: today, rent_amount: tenancy.rent_amount as number | '' });
    const target = rooms.find((r) => r.id === form.data.room_id);

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Pindahkan {tenancy.tenant?.name}</DialogTitle>
                <DialogDescription>Dari Kamar {tenancy.room?.number}. Riwayat hunian tetap tersambung, dan deposit ikut dialihkan ke kamar baru.</DialogDescription>
                {rooms.length === 0 ? (
                    <p className="text-sm text-ink-2">Tidak ada kamar berstatus Tersedia untuk tujuan pindah.</p>
                ) : (
                    <form
                        className="grid gap-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post(`/pemilik/penghuni/${tenancy.id}/pindah-kamar`, { onSuccess: onClose });
                        }}
                    >
                        <Field label="Kamar tujuan" error={form.errors.room_id}>
                            <NativeSelect
                                value={form.data.room_id}
                                onChange={(e) => {
                                    const r = rooms.find((x) => x.id === e.target.value);
                                    form.setData((d) => ({ ...d, room_id: e.target.value, rent_amount: r ? r.price : d.rent_amount }));
                                }}
                            >
                                <option value="" disabled>
                                    Pilih kamar
                                </option>
                                {rooms.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {`${r.property} · Kamar ${r.number}${r.type ? ` (${r.type})` : ''}`}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Tanggal pindah" error={form.errors.move_date}>
                            <Input
                                type="date"
                                value={form.data.move_date}
                                min={tenancy.start_date}
                                max={tenancy.end_date ?? undefined}
                                onChange={(e) => form.setData('move_date', e.target.value)}
                            />
                        </Field>
                        <Field label="Tarif di kamar baru per bulan" hint={target ? `Harga kamar ini ${rupiah(target.price)}/bulan.` : undefined} error={form.errors.rent_amount}>
                            <MoneyInput value={form.data.rent_amount} onChange={(v) => form.setData('rent_amount', v)} invalid={!!form.errors.rent_amount} />
                        </Field>
                        <p className="rounded-xl bg-ice px-4 py-3 text-[13px] text-ink-2">
                            Tagihan belum lunas untuk periode yang dimulai pada atau setelah tanggal pindah dibatalkan dan diterbitkan ulang dengan tarif kamar baru.
                        </p>
                        <DialogActions onClose={onClose} processing={form.processing} label="Pindahkan" />
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
