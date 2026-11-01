import { Head, Link, useForm } from '@inertiajs/react';
import { BedDouble, ChevronLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import { EmptyState } from '@/components/shared/empty-state';
import { Field, MoneyInput } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Input, NativeSelect } from '@/components/ui/input';
import { firstPeriodOptions, periodEnd } from '@/lib/billing';
import { cycleLabel, date, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

export type AvailableRoom = { id: string; number: string; type: string | null; property: string; price: number; deposit: number };

type Props = { rooms: AvailableRoom[]; genders: Option[]; today: string };

/** Tambah penghuni manual untuk penghuni lama (PRD OWN-TEN-01, UI/UX Brief 6.5: form satu halaman). */
export default function TenantCreate({ rooms, genders, today }: Props) {
    const form = useForm({
        name: '',
        phone: '',
        email: '',
        gender: '',
        room_id: '',
        start_date: today,
        end_date: '',
        rent_amount: '' as number | '',
        billing_cycle_months: '1',
        first_period_start: '',
        deposit_amount: 0 as number | '',
        deposit_status: 'dibayar',
        emergency_contact_name: '',
        emergency_contact_phone: '',
        emergency_contact_relation: '',
    });
    const e = form.errors;
    const room = rooms.find((r) => r.id === form.data.room_id);
    const cycle = Number(form.data.billing_cycle_months);
    const periods = form.data.start_date ? firstPeriodOptions(form.data.start_date, cycle, today) : [];
    // Bawaan: periode pertama yang belum dimulai, agar tagihan pertama tidak langsung terlambat.
    const firstPeriod = periods.includes(form.data.first_period_start) ? form.data.first_period_start : (periods.find((p) => p >= today) ?? periods[0] ?? '');
    const billingDay = form.data.start_date ? Number(form.data.start_date.slice(8, 10)) : 1;

    const pickRoom = (id: string) => {
        const r = rooms.find((x) => x.id === id);

        form.setData((d) => ({
            ...d,
            room_id: id,
            rent_amount: d.rent_amount === '' && r ? r.price : d.rent_amount,
            deposit_amount: d.deposit_amount === 0 && r ? r.deposit : d.deposit_amount,
        }));
    };

    if (rooms.length === 0) {
        return (
            <>
                <Head title="Tambah penghuni" />
                <BackLink />
                <h1 className="mt-3 mb-6 text-[28px] font-semibold md:text-[32px]">Tambah penghuni</h1>
                <EmptyState icon={<BedDouble />} className="bg-surface">
                    Tidak ada kamar berstatus Tersedia. Ubah status kamar di menu{' '}
                    <Link href="/pemilik/kamar" className="font-semibold underline">
                        Kamar
                    </Link>{' '}
                    terlebih dahulu.
                </EmptyState>
            </>
        );
    }

    return (
        <>
            <Head title="Tambah penghuni" />
            <BackLink />
            <h1 className="mt-3 text-[28px] font-semibold md:text-[32px]">Tambah penghuni</h1>
            <p className="mt-1.5 max-w-2xl text-[15px] text-ink-2">
                Untuk penghuni yang sudah tinggal sebelum memakai Seatap. Penghuni menerima link undangan untuk mengaktifkan akunnya tanpa perlu mendaftar.
            </p>

            <form
                className="mt-6 grid max-w-3xl gap-4"
                onSubmit={(ev) => {
                    ev.preventDefault();
                    form.transform((d) => ({ ...d, first_period_start: firstPeriod }));
                    form.post('/pemilik/penghuni');
                }}
            >
                <Section title="Data penghuni">
                    <Field label="Nama lengkap" error={e.name}>
                        <Input value={form.data.name} onChange={(ev) => form.setData('name', ev.target.value)} autoComplete="off" />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Nomor WhatsApp" hint="Link undangan dikirim ke nomor ini." error={e.phone}>
                            <Input inputMode="tel" placeholder="08xxxxxxxxxx" value={form.data.phone} onChange={(ev) => form.setData('phone', ev.target.value)} />
                        </Field>
                        <Field label="Email (opsional)" error={e.email}>
                            <Input type="email" value={form.data.email} onChange={(ev) => form.setData('email', ev.target.value)} />
                        </Field>
                    </div>
                    <Field label="Jenis kelamin (opsional)" error={e.gender}>
                        <Segmented options={[{ value: '', label: 'Tidak diisi' }, ...genders]} value={form.data.gender} onChange={(v) => form.setData('gender', v)} />
                    </Field>
                </Section>

                <Section title="Kamar & masa sewa">
                    <Field label="Kamar" hint="Hanya kamar berstatus Tersedia." error={e.room_id}>
                        <NativeSelect value={form.data.room_id} onChange={(ev) => pickRoom(ev.target.value)}>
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
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Tanggal mulai sewa" hint="Boleh di masa lalu untuk penghuni lama." error={e.start_date}>
                            <Input type="date" value={form.data.start_date} onChange={(ev) => form.setData('start_date', ev.target.value)} />
                        </Field>
                        <Field label="Tanggal berakhir (opsional)" hint="Kosongkan bila sewa berjalan terus." error={e.end_date}>
                            <Input type="date" min={form.data.start_date} value={form.data.end_date} onChange={(ev) => form.setData('end_date', ev.target.value)} />
                        </Field>
                    </div>
                </Section>

                <Section title="Tarif & tagihan">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Tarif sewa per bulan" hint={room ? `Harga kamar ini ${rupiah(room.price)}/bulan.` : undefined} error={e.rent_amount}>
                            <MoneyInput value={form.data.rent_amount} onChange={(v) => form.setData('rent_amount', v)} invalid={!!e.rent_amount} />
                        </Field>
                        <Field label="Durasi pembayaran" error={e.billing_cycle_months}>
                            <NativeSelect value={form.data.billing_cycle_months} onChange={(ev) => form.setData('billing_cycle_months', ev.target.value)}>
                                {[1, 3, 6, 12].map((c) => (
                                    <option key={c} value={String(c)}>
                                        {cycleLabel(c)}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    </div>
                    <Field
                        label="Tagihan pertama lewat Seatap"
                        hint="Seatap tidak membuat tagihan mundur. Periode sebelumnya dianggap sudah diselesaikan di luar sistem."
                        error={e.first_period_start}
                    >
                        <div className="grid gap-2 sm:grid-cols-3">
                            {periods.map((p) => (
                                <button
                                    type="button"
                                    key={p}
                                    aria-pressed={p === firstPeriod}
                                    onClick={() => form.setData('first_period_start', p)}
                                    className={cn(
                                        'rounded-xl border px-3.5 py-2.5 text-left text-sm',
                                        p === firstPeriod ? 'border-charcoal bg-charcoal text-smoke' : 'border-line hover:border-line-strong',
                                    )}
                                >
                                    <span className="block font-semibold">{date(p)}</span>
                                    <span className={cn('text-[13px]', p === firstPeriod ? 'text-smoke/75' : 'text-ink-2')}>
                                        s.d. {date(periodEnd(p, billingDay, cycle))}
                                        {p < today && ' · sedang berjalan'}
                                    </span>
                                </button>
                            ))}
                        </div>
                    </Field>
                    {form.data.rent_amount !== '' && form.data.rent_amount > 0 && (
                        <p className="rounded-xl bg-ice px-4 py-3 text-sm text-ink-2">
                            Tagihan {cycleLabel(cycle).toLowerCase()} sebesar <span className="font-semibold text-ink tabular">{rupiah(form.data.rent_amount * cycle)}</span> terbit
                            7 hari sebelum setiap periode dimulai, mulai periode {date(firstPeriod)}.
                        </p>
                    )}
                </Section>

                <Section title="Deposit">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Nominal deposit" hint="Isi 0 bila tidak ada deposit." error={e.deposit_amount}>
                            <MoneyInput value={form.data.deposit_amount} onChange={(v) => form.setData('deposit_amount', v)} />
                        </Field>
                        {form.data.deposit_amount !== '' && form.data.deposit_amount > 0 && (
                            <Field label="Status deposit" error={e.deposit_status}>
                                <Segmented
                                    options={[
                                        { value: 'dibayar', label: 'Sudah dibayar' },
                                        { value: 'belum_dibayar', label: 'Belum dibayar' },
                                    ]}
                                    value={form.data.deposit_status}
                                    onChange={(v) => form.setData('deposit_status', v)}
                                />
                            </Field>
                        )}
                    </div>
                </Section>

                <Section title="Kontak darurat (opsional)">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label="Nama" error={e.emergency_contact_name}>
                            <Input value={form.data.emergency_contact_name} onChange={(ev) => form.setData('emergency_contact_name', ev.target.value)} />
                        </Field>
                        <Field label="Nomor telepon" error={e.emergency_contact_phone}>
                            <Input inputMode="tel" value={form.data.emergency_contact_phone} onChange={(ev) => form.setData('emergency_contact_phone', ev.target.value)} />
                        </Field>
                        <Field label="Hubungan" error={e.emergency_contact_relation}>
                            <Input
                                placeholder="cth: Orang tua"
                                value={form.data.emergency_contact_relation}
                                onChange={(ev) => form.setData('emergency_contact_relation', ev.target.value)}
                            />
                        </Field>
                    </div>
                </Section>

                <div className="flex justify-end gap-2">
                    <Button asChild variant="outline">
                        <Link href="/pemilik/penghuni">Batal</Link>
                    </Button>
                    <Button type="submit" loading={form.processing}>
                        Simpan & buat undangan
                    </Button>
                </div>
            </form>
        </>
    );
}

function BackLink() {
    return (
        <Link href="/pemilik/penghuni" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
            <ChevronLeft className="size-4" /> Penghuni
        </Link>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="grid gap-4 rounded-2xl bg-surface p-5 md:p-6">
            <h2 className="text-lg font-semibold">{title}</h2>
            {children}
        </section>
    );
}

export function Segmented({ options, value, onChange }: { options: Option[]; value: string; onChange: (value: string) => void }) {
    return (
        <div className="grid auto-cols-fr grid-flow-col gap-1 rounded-xl bg-ice p-1">
            {options.map((o) => (
                <button
                    type="button"
                    key={o.value}
                    aria-pressed={value === o.value}
                    onClick={() => onChange(o.value)}
                    className={cn('h-10 rounded-lg px-2 text-sm font-semibold', value === o.value ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                >
                    {o.label}
                </button>
            ))}
        </div>
    );
}
