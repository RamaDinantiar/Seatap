import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronLeft, MapPinCheck } from 'lucide-react';
import { useState } from 'react';
import { GoogleAddressSearch } from '@/components/owner/google-address-search';
import { PinMap } from '@/components/owner/pin-map';
import { Field, MoneyInput } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Input, Textarea } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { PlaceSelection } from '@/lib/google-places';
import type { Option } from '@/types';

type Props = {
    facilities: { id: number; name: string }[];
    roomFacilities: { id: number; name: string }[];
    genders: Option[];
    googleMapsKey: string | null;
    googleAddressRequired: boolean;
};

/** Permintaan JSON ke server Seatap (CSRF lewat cookie XSRF-TOKEN). */
async function api<T>(url: string, init?: { method: 'GET' | 'POST'; body?: unknown }): Promise<{ ok: boolean; data: T & { message?: string } }> {
    const xsrf = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
    const res = await fetch(url, {
        method: init?.method ?? 'GET',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrf },
        body: init?.body ? JSON.stringify(init.body) : undefined,
        credentials: 'same-origin',
    });

    return { ok: res.ok, data: await res.json().catch(() => ({})) };
}

const STEPS = ['Informasi dasar', 'Lokasi', 'Fasilitas & peraturan', 'Tipe kamar & kamar', 'Pengaturan sewa'];

/** Pembuatan properti pertama: dibagi per langkah (UI/UX Brief 6.2). */
export default function PropertyCreate({ facilities, roomFacilities, genders, googleMapsKey, googleAddressRequired }: Props) {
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
        google_place_id: '',
        google_maps_url: '',
        pin_confirmed: false,
        rules: '',
        facility_ids: [] as number[],
        deposit_amount: 500000 as number | '',
        allowed_billing_cycles: ['1'] as string[],
        grace_days: 0,
        room_type: { name: '', size_m2: '', monthly_price: '' as number | '', facility_ids: [] as number[] },
        rooms: { start: 1, count: 10, floor: 1 },
    });
    const e = form.errors as Record<string, string>;
    const [picked, setPicked] = useState<string | null>(null);
    const [link, setLink] = useState('');
    const [linkError, setLinkError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [pinNote, setPinNote] = useState<string | null>(null);

    // Alamat dipilih dari Google: isi kolom alamat, lalu cari titik awal pin lewat OpenStreetMap (bukan koordinat Google).
    const onPlace = async (p: PlaceSelection) => {
        setPicked(p.address);
        setPinNote(null);
        form.setData((d) => ({
            ...d,
            google_place_id: p.placeId,
            google_maps_url: '',
            pin_confirmed: false,
            address_line: p.address || d.address_line,
            street_name: p.street || d.street_name,
            village: p.village || d.village,
            district: p.district || d.district,
            city: p.city || d.city,
            province: p.province || d.province,
        }));

        const found = await api<{ lat: number; lng: number } | null>(`/pemilik/properti/cari-titik?q=${encodeURIComponent(p.address)}`);

        if (found.ok && found.data && 'lat' in found.data && found.data.lat) {
            form.setData((d) => ({ ...d, lat: found.data.lat, lng: found.data.lng }));
            setPinNote('Pin ditaruh di sekitar alamat ini. Geser tepat ke bangunan kos Anda.');
        } else {
            setPinNote('Titik alamat belum ditemukan otomatis. Geser pin ke bangunan kos Anda.');
        }
    };

    const readLink = async () => {
        setBusy(true);
        setLinkError(null);
        const res = await api<{ lat: number; lng: number; url: string }>('/pemilik/properti/tautan-maps', { method: 'POST', body: { url: link } });
        setBusy(false);

        if (!res.ok) {
            setLinkError(res.data.message ?? 'Tautan tidak dapat dibaca.');

            return;
        }

        setPicked('Tautan Google Maps');
        setPinNote('Pin ditaruh sesuai tautan. Pastikan sudah tepat di bangunan kos Anda.');
        form.setData((d) => ({ ...d, google_maps_url: res.data.url, google_place_id: '', pin_confirmed: false, lat: res.data.lat, lng: res.data.lng }));
    };

    const clearPick = () => {
        setPicked(null);
        setPinNote(null);
        form.setData((d) => ({ ...d, google_place_id: '', google_maps_url: '', pin_confirmed: false }));
    };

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
                    <div className="grid gap-3 rounded-2xl bg-ice p-4">
                        <div>
                            <p className="text-[15px] font-semibold">Alamat di Google Maps</p>
                            <p className="mt-0.5 text-[13px] text-ink-2">
                                {googleAddressRequired
                                    ? 'Cari kos Anda di Google Maps dan pilih hasilnya. Jika kos belum terdaftar, pilih alamat jalan atau bangunan terdekat, lalu geser pin ke bangunan yang benar.'
                                    : 'Cari kos Anda di Google Maps, atau tempel tautannya. Jika belum tersedia, isi alamat manual di bawah.'}
                            </p>
                        </div>
                        {picked ? (
                            <div className="flex items-start justify-between gap-3 rounded-xl bg-surface px-4 py-3">
                                <p className="flex items-start gap-2 text-[14px]">
                                    <MapPinCheck className="mt-0.5 size-4 shrink-0" />
                                    <span>{picked}</span>
                                </p>
                                <button type="button" onClick={clearPick} className="shrink-0 text-[13px] font-semibold text-ink-2 underline underline-offset-2 hover:text-ink">
                                    Ganti
                                </button>
                            </div>
                        ) : (
                            <>
                                {googleMapsKey && <GoogleAddressSearch apiKey={googleMapsKey} onSelect={onPlace} />}
                                <div className="grid gap-2 sm:grid-cols-[1fr_auto]">
                                    <Input
                                        value={link}
                                        onChange={(ev) => setLink(ev.target.value)}
                                        placeholder="Atau tempel tautan Google Maps (maps.app.goo.gl/...)"
                                        aria-label="Tautan Google Maps"
                                        inputMode="url"
                                    />
                                    <Button type="button" variant="outline" onClick={readLink} disabled={busy || !link.trim()}>
                                        Gunakan tautan
                                    </Button>
                                </div>
                                {linkError && (
                                    <p className="text-[13px] text-danger" role="alert">
                                        {linkError}
                                    </p>
                                )}
                            </>
                        )}
                        {(e.google_place_id || e.google_maps_url) && (
                            <p className="text-[13px] text-danger" role="alert">
                                {e.google_place_id ?? e.google_maps_url}
                            </p>
                        )}
                    </div>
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
                    <Field label="Titik peta" hint={pinNote ?? 'Geser pin atau ketuk peta untuk menandai lokasi bangunan.'} error={e.lat}>
                        <div className="relative h-72 overflow-hidden rounded-xl">
                            <PinMap
                                className="absolute inset-0"
                                lat={form.data.lat}
                                lng={form.data.lng}
                                onChange={(lat, lng) => form.setData((d) => ({ ...d, lat, lng, pin_confirmed: false }))}
                            />
                        </div>
                    </Field>
                    {(form.data.google_place_id || form.data.google_maps_url) && (
                        <div>
                            <label className="flex items-start gap-2.5 text-[14px]">
                                <input
                                    type="checkbox"
                                    className="mt-0.5 size-4 shrink-0 accent-charcoal"
                                    checked={form.data.pin_confirmed}
                                    onChange={(ev) => form.setData('pin_confirmed', ev.target.checked)}
                                    aria-invalid={!!e.pin_confirmed}
                                />
                                <span>Pin sudah tepat di bangunan kos saya.</span>
                            </label>
                            {e.pin_confirmed && (
                                <p className="mt-1 text-[13px] text-danger" role="alert">
                                    {e.pin_confirmed}
                                </p>
                            )}
                        </div>
                    )}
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
