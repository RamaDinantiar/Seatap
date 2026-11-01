import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { PinMap } from '@/components/owner/pin-map';
import { Field, MoneyInput } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Input, Textarea } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

type Props = { facilities: { id: number; name: string }[]; roomFacilities: { id: number; name: string }[]; genders: Option[] };

const STEPS = ['Informasi dasar', 'Lokasi', 'Fasilitas & peraturan', 'Tipe kamar & kamar', 'Pengaturan sewa'];

/** Pembuatan properti pertama: dibagi per langkah (UI/UX Brief 6.2). */
export default function PropertyCreate({ facilities, roomFacilities, genders }: Props) {
    const form = useForm({
        name: '',
        gender_type: 'campur',
        description: '',
        address_line: '',
        street_name: '',
        village: '',
        district: '',
        city: 'Depok',
        province: 'Jawa Barat',
        lat: -6.3606,
        lng: 106.8272,
        rules: '',
        facility_ids: [] as number[],
        deposit_amount: 500000 as number | '',
        allowed_billing_cycles: ['1'] as string[],
        grace_days: 0,
        room_type: { name: '', size_m2: '', monthly_price: '' as number | '', facility_ids: [] as number[] },
        rooms: { start: 1, count: 10, floor: 1 },
    });
    const e = form.errors as Record<string, string>;

    const toggle = (list: number[], id: number) => (list.includes(id) ? list.filter((x) => x !== id) : [...list, id]);

    return (
        <>
            <Head title="Tambah properti" />
            <Link href="/pemilik/properti" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
                <ChevronLeft className="size-4" /> Properti
            </Link>
            <h1 className="mt-3 text-[28px] font-semibold md:text-[32px]">Tambah properti</h1>
            <ol className="mt-5 scrollbar-none flex gap-2 overflow-x-auto">
                {STEPS.map((s, i) => (
                    <li key={s}>
                        <a href={`#langkah-${i + 1}`} className="flex shrink-0 items-center gap-2 rounded-full bg-surface px-3 py-1.5 text-sm whitespace-nowrap">
                            <span className="grid size-5 place-items-center rounded-full bg-charcoal text-[11px] font-semibold text-smoke">{i + 1}</span>
                            {s}
                        </a>
                    </li>
                ))}
            </ol>

            <form
                className="mt-6 grid max-w-3xl gap-4"
                onSubmit={(ev) => {
                    ev.preventDefault();
                    form.post('/pemilik/properti');
                }}
            >
                <Section n={1} title="Informasi dasar">
                    <Field label="Nama kos" error={e.name}>
                        <Input placeholder="cth: Kos Melati Depok" value={form.data.name} onChange={(ev) => form.setData('name', ev.target.value)} />
                    </Field>
                    <Field label="Tipe kos">
                        <div className="grid grid-cols-3 gap-1 rounded-xl bg-ice p-1">
                            {genders.map((g) => (
                                <button
                                    type="button"
                                    key={g.value}
                                    onClick={() => form.setData('gender_type', g.value)}
                                    className={cn('h-10 rounded-lg text-sm font-semibold', form.data.gender_type === g.value ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                                >
                                    {g.label}
                                </button>
                            ))}
                        </div>
                    </Field>
                    <Field label="Deskripsi">
                        <Textarea
                            value={form.data.description}
                            onChange={(ev) => form.setData('description', ev.target.value)}
                            placeholder="Ceritakan lingkungan, akses transportasi, dan keunggulan kos Anda."
                        />
                    </Field>
                </Section>

                <Section n={2} title="Lokasi">
                    <Field label="Alamat lengkap" error={e.address_line} hint="Alamat lengkap hanya ditampilkan kepada penyewa yang pengajuannya sudah disetujui.">
                        <Input value={form.data.address_line} onChange={(ev) => form.setData('address_line', ev.target.value)} />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Nama jalan (tampil publik)">
                            <Input value={form.data.street_name} onChange={(ev) => form.setData('street_name', ev.target.value)} />
                        </Field>
                        <Field label="Kelurahan">
                            <Input value={form.data.village} onChange={(ev) => form.setData('village', ev.target.value)} />
                        </Field>
                        <Field label="Kecamatan" error={e.district}>
                            <Input value={form.data.district} onChange={(ev) => form.setData('district', ev.target.value)} />
                        </Field>
                        <Field label="Kota" error={e.city}>
                            <Input value={form.data.city} onChange={(ev) => form.setData('city', ev.target.value)} />
                        </Field>
                    </div>
                    <Field label="Titik peta" hint="Geser pin atau ketuk peta untuk menandai lokasi bangunan." error={e.lat}>
                        <div className="relative h-72 overflow-hidden rounded-xl">
                            <PinMap className="absolute inset-0" lat={form.data.lat} lng={form.data.lng} onChange={(lat, lng) => form.setData((d) => ({ ...d, lat, lng }))} />
                        </div>
                    </Field>
                </Section>

                <Section n={3} title="Fasilitas umum & peraturan">
                    <div className="flex flex-wrap gap-2">
                        {facilities.map((f) => (
                            <Chip key={f.id} on={form.data.facility_ids.includes(f.id)} onClick={() => form.setData('facility_ids', toggle(form.data.facility_ids, f.id))}>
                                {f.name}
                            </Chip>
                        ))}
                    </div>
                    <Field label="Peraturan kos" hint="Satu peraturan per baris.">
                        <Textarea
                            value={form.data.rules}
                            onChange={(ev) => form.setData('rules', ev.target.value)}
                            placeholder={'Jam bertamu sampai pukul 21.00\nDilarang membawa hewan peliharaan'}
                        />
                    </Field>
                </Section>

                <Section n={4} title="Tipe kamar & kamar">
                    <div className="grid gap-4 sm:grid-cols-[2fr_1fr]">
                        <Field label="Nama tipe kamar" error={e['room_type.name']}>
                            <Input
                                placeholder="cth: Kamar AC + KM Dalam"
                                value={form.data.room_type.name}
                                onChange={(ev) => form.setData('room_type', { ...form.data.room_type, name: ev.target.value })}
                            />
                        </Field>
                        <Field label="Ukuran (m²)">
                            <Input
                                inputMode="decimal"
                                value={form.data.room_type.size_m2}
                                onChange={(ev) => form.setData('room_type', { ...form.data.room_type, size_m2: ev.target.value })}
                            />
                        </Field>
                    </div>
                    <Field label="Harga bulanan" error={e['room_type.monthly_price']}>
                        <MoneyInput value={form.data.room_type.monthly_price} onChange={(v) => form.setData('room_type', { ...form.data.room_type, monthly_price: v })} />
                    </Field>
                    <div className="flex flex-wrap gap-2">
                        {roomFacilities.map((f) => (
                            <Chip
                                key={f.id}
                                on={form.data.room_type.facility_ids.includes(f.id)}
                                onClick={() => form.setData('room_type', { ...form.data.room_type, facility_ids: toggle(form.data.room_type.facility_ids, f.id) })}
                            >
                                {f.name}
                            </Chip>
                        ))}
                    </div>
                    <div className="grid grid-cols-3 gap-3">
                        <Field label="Nomor awal" error={e['rooms.start']}>
                            <Input
                                inputMode="numeric"
                                value={form.data.rooms.start}
                                onChange={(ev) => form.setData('rooms', { ...form.data.rooms, start: Number(ev.target.value) || 0 })}
                            />
                        </Field>
                        <Field label="Jumlah kamar" error={e['rooms.count']}>
                            <Input
                                inputMode="numeric"
                                value={form.data.rooms.count}
                                onChange={(ev) => form.setData('rooms', { ...form.data.rooms, count: Number(ev.target.value) || 0 })}
                            />
                        </Field>
                        <Field label="Lantai">
                            <Input
                                inputMode="numeric"
                                value={form.data.rooms.floor}
                                onChange={(ev) => form.setData('rooms', { ...form.data.rooms, floor: Number(ev.target.value) || 0 })}
                            />
                        </Field>
                    </div>
                    <p className="text-[13px] text-ink-2">
                        Akan dibuat kamar nomor {form.data.rooms.start}–{form.data.rooms.start + Math.max(0, form.data.rooms.count - 1)}.
                    </p>
                </Section>

                <Section n={5} title="Pengaturan sewa">
                    <Field label="Deposit standar">
                        <MoneyInput value={form.data.deposit_amount} onChange={(v) => form.setData('deposit_amount', v)} />
                    </Field>
                    <Field label="Durasi pembayaran yang diizinkan" error={e.allowed_billing_cycles}>
                        <div className="flex flex-wrap gap-2">
                            {['1', '3', '6', '12'].map((c) => (
                                <Chip
                                    key={c}
                                    on={form.data.allowed_billing_cycles.includes(c)}
                                    onClick={() =>
                                        form.setData(
                                            'allowed_billing_cycles',
                                            form.data.allowed_billing_cycles.includes(c)
                                                ? form.data.allowed_billing_cycles.filter((x) => x !== c)
                                                : [...form.data.allowed_billing_cycles, c],
                                        )
                                    }
                                >
                                    {c} bulan
                                </Chip>
                            ))}
                        </div>
                    </Field>
                    <Field label="Masa tenggang (hari)" hint="Jarak antara awal periode dan jatuh tempo.">
                        <Input inputMode="numeric" value={form.data.grace_days} onChange={(ev) => form.setData('grace_days', Number(ev.target.value) || 0)} className="max-w-32" />
                    </Field>
                </Section>

                <div className="sticky bottom-4 flex justify-end gap-2 rounded-2xl bg-surface p-4 shadow-float">
                    <Button asChild variant="outline">
                        <Link href="/pemilik/properti">Batal</Link>
                    </Button>
                    <Button type="submit" loading={form.processing}>
                        Simpan sebagai draf
                    </Button>
                </div>
            </form>
        </>
    );
}

function Section({ n, title, children }: { n: number; title: string; children: React.ReactNode }) {
    return (
        <section id={`langkah-${n}`} className="grid scroll-mt-24 gap-4 rounded-2xl bg-surface p-5 md:p-6">
            <h2 className="flex items-center gap-3 text-lg font-semibold">
                <span className="grid size-7 place-items-center rounded-full bg-charcoal text-sm text-smoke">{n}</span>
                {title}
            </h2>
            {children}
        </section>
    );
}

function Chip({ on, onClick, children }: { on: boolean; onClick: () => void; children: React.ReactNode }) {
    return (
        <button
            type="button"
            aria-pressed={on}
            onClick={onClick}
            className={cn('h-9 rounded-full border px-3.5 text-sm', on ? 'border-charcoal bg-charcoal text-smoke' : 'border-line hover:border-line-strong')}
        >
            {children}
        </button>
    );
}
