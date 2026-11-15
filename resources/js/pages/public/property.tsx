import { Link, router, useForm } from '@inertiajs/react';
import { Seo, type SeoData } from '@/components/seo/seo';
import { BadgeCheck, ChevronDown, ChevronLeft, ChevronRight, Images, MapPin, MessageCircle, Ruler, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { FavoriteButton } from '@/components/public/favorite-button';
import { AvailabilityLabel } from '@/components/public/property-card';
import { RouteMap } from '@/components/public/lazy-maps';
import type { NearbyArea } from '@/components/public/route-map';
import { distanceLabel } from '@/lib/maps';
import { FacilityIcon } from '@/components/shared/facility-icon';
import { Field } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Input, NativeSelect, Textarea } from '@/components/ui/input';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { useIsMobile } from '@/hooks/use-mobile';
import PublicLayout from '@/layouts/public-layout';
import { cycleLabel, date, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Facility, PropertyCard } from '@/types';
import { responsive } from '@/lib/image';

type RoomType = {
    id: string;
    name: string;
    description: string | null;
    size_m2: number | null;
    monthly_price: number;
    yearly_price: number | null;
    available: number;
    facilities: Facility[];
};

type Props = {
    property: PropertyCard & {
        description: string | null;
        rules: string | null;
        deposit: number;
        billing_cycles: number[];
        common_facilities: Facility[];
        room_types: RoomType[];
        owner: { first_name: string; joined: string; verified: boolean };
        whatsapp_url: string | null;
    };
    canApply: boolean;
    isGuest: boolean;
    chat: { can_chat: boolean; existing_url: string | null };
    applyDefaults: { move_in: string | null; cycle: number | null };
    profileComplete: boolean;
    seo: SeoData;
    nearby: NearbyArea[];
};

export default function PropertyPage({ property, canApply, isGuest, chat, applyDefaults, profileComplete, seo, nearby }: Props) {
    const [applyType, setApplyType] = useState<RoomType | null>(null);
    const [contactOpen, setContactOpen] = useState(false);
    const [photoIndex, setPhotoIndex] = useState(0);
    const [rulesOpen, setRulesOpen] = useState(false);
    const available = property.room_types.filter((t) => t.available > 0);
    const cheapest = available[0] ?? property.room_types[0];

    const startApply = (type: RoomType) => {
        if (isGuest) {
            router.visit('/masuk');

            return;
        }

        setApplyType(type);
    };

    // Hubungi pemilik: chat di Seatap (wajib masuk). Pengunjung belum login diarahkan masuk/daftar dulu.
    const startContact = () => {
        if (isGuest) {
            router.visit('/masuk');

            return;
        }

        setContactOpen(true);
    };
    const contactDisabled = !chat.can_chat && !isGuest;

    return (
        <PublicLayout>
            <Seo seo={seo} />

            <div className="container-page pt-24 pb-28 md:pt-32 lg:pb-16">
                <nav className="mb-4 text-sm text-ink-2" aria-label="Breadcrumb">
                    <Link href="/cari" className="inline-flex min-h-10 items-center gap-1 hover:text-ink">
                        <ChevronLeft className="size-4" /> Kembali ke hasil pencarian
                    </Link>
                </nav>

                {/* Galeri: 1 besar + 4 kecil (desktop), carousel (HP) */}
                <div className="relative">
                    <div className="hidden h-[460px] grid-cols-4 grid-rows-2 gap-2 overflow-hidden rounded-3xl md:grid">
                        {property.photos.slice(0, 5).map((photo, i, list) => {
                            const small = list.length - 1;
                            // Isi grid 1 besar + 4 kecil tanpa sel kosong bila foto kurang dari 5.
                            const span = i === 0 ? 'col-span-2 row-span-2' : small === 1 ? 'col-span-2 row-span-2' : small === 2 || (small === 3 && i === 3) ? 'col-span-2' : '';

                            // Galeri desktop disembunyikan di HP; lazy agar HP tidak ikut mengunduhnya.
                            return (
                                <img
                                    key={photo.url + i}
                                    {...responsive(photo.url, i === 0 ? '50vw' : '25vw')}
                                    alt={photo.caption ?? property.name}
                                    loading="lazy"
                                    className={cn('size-full object-cover', span)}
                                />
                            );
                        })}
                    </div>
                    <div className="relative aspect-[4/3] overflow-hidden rounded-3xl md:hidden">
                        <img
                            {...responsive(property.photos[photoIndex]?.url, '100vw')}
                            fetchPriority={photoIndex === 0 ? 'high' : undefined}
                            alt={property.photos[photoIndex]?.caption ?? property.name}
                            className="size-full object-cover"
                        />
                        <div className="absolute inset-x-3 top-1/2 flex -translate-y-1/2 justify-between">
                            <button
                                onClick={() => setPhotoIndex((i) => (i - 1 + property.photos.length) % property.photos.length)}
                                className="grid size-9 place-items-center rounded-full bg-smoke/90"
                                aria-label="Foto sebelumnya"
                            >
                                <ChevronLeft className="size-5" />
                            </button>
                            <button
                                onClick={() => setPhotoIndex((i) => (i + 1) % property.photos.length)}
                                className="grid size-9 place-items-center rounded-full bg-smoke/90"
                                aria-label="Foto berikutnya"
                            >
                                <ChevronRight className="size-5" />
                            </button>
                        </div>
                        <span className="absolute right-3 bottom-3 flex items-center gap-1.5 rounded-full bg-charcoal/80 px-3 py-1 text-xs font-semibold text-smoke">
                            <Images className="size-3.5" /> {photoIndex + 1}/{property.photos.length}
                        </span>
                    </div>
                    <FavoriteButton propertyId={property.id} active={property.is_favorite} className="absolute top-4 right-4 size-11" />
                </div>

                <div className="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_380px]">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="rounded-full bg-charcoal px-3 py-1 text-xs font-semibold text-smoke">Kos {property.gender.label}</span>
                            {property.is_exclusive && <span className="rounded-full bg-ice px-3 py-1 text-xs font-semibold">Eksklusif</span>}
                            <AvailabilityLabel count={property.available_rooms} className="px-3 py-1 text-xs" />
                        </div>
                        <h1 className="mt-3 text-[28px] leading-tight font-semibold md:text-[40px]">{property.name}</h1>
                        <p className="mt-2 flex items-center gap-1.5 text-[15px] text-ink-2">
                            <MapPin className="size-4" /> {property.area}
                        </p>

                        {property.description && (
                            <section className="mt-8">
                                <h2 className="text-xl font-semibold">Tentang kos ini</h2>
                                <p className="mt-3 text-base leading-relaxed whitespace-pre-line">{property.description}</p>
                            </section>
                        )}

                        <section className="mt-10" aria-labelledby="tipe-kamar">
                            <h2 id="tipe-kamar" className="text-xl font-semibold">
                                Tipe kamar
                            </h2>
                            <div className="mt-4 grid gap-4">
                                {property.room_types.map((type) => (
                                    <article key={type.id} className="rounded-2xl border border-line bg-surface p-5">
                                        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <h3 className="text-lg font-semibold">{type.name}</h3>
                                                <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-2">
                                                    {type.size_m2 && (
                                                        <span className="flex items-center gap-1">
                                                            <Ruler className="size-3.5" /> {type.size_m2} m²
                                                        </span>
                                                    )}
                                                    <AvailabilityLabel count={type.available} />
                                                </p>
                                            </div>
                                            <div className="sm:text-right">
                                                <p className="font-display text-2xl font-semibold tabular">
                                                    {rupiah(type.monthly_price)}
                                                    <span className="font-sans text-sm font-medium text-ink-2">/bulan</span>
                                                </p>
                                                {type.yearly_price && <p className="text-sm text-ink-2 tabular">{rupiah(type.yearly_price)}/tahun</p>}
                                            </div>
                                        </div>
                                        <ul className="mt-4 flex flex-wrap gap-2">
                                            {type.facilities.map((f) => (
                                                <li key={f.name} className="flex items-center gap-1.5 rounded-full bg-ice px-3 py-1.5 text-[13px] font-medium">
                                                    <FacilityIcon name={f.icon} className="size-4" /> {f.name}
                                                </li>
                                            ))}
                                        </ul>
                                        <div className="mt-5 flex flex-wrap justify-end gap-2">
                                            <ContactOwnerButton onClick={startContact} disabled={contactDisabled} />
                                            {type.available > 0 ? (
                                                <Button onClick={() => startApply(type)} disabled={!canApply && !isGuest}>
                                                    Ajukan Sewa
                                                </Button>
                                            ) : (
                                                <Button variant="secondary" disabled>
                                                    Penuh
                                                </Button>
                                            )}
                                        </div>
                                    </article>
                                ))}
                            </div>
                            {!canApply && !isGuest && <p className="mt-3 text-[13px] text-ink-2">Pengajuan sewa hanya untuk akun pencari kos.</p>}
                        </section>

                        <section className="mt-10">
                            <h2 className="text-xl font-semibold">Fasilitas umum</h2>
                            <ul className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                {property.common_facilities.map((f) => (
                                    <li key={f.name} className="flex items-center gap-2.5 text-[15px]">
                                        <FacilityIcon name={f.icon} className="size-5 text-ink-2" /> {f.name}
                                    </li>
                                ))}
                            </ul>
                        </section>

                        {property.rules && (
                            <section className="mt-10 rounded-2xl bg-ice">
                                <button className="flex w-full items-center justify-between px-5 py-4 text-left" onClick={() => setRulesOpen((v) => !v)} aria-expanded={rulesOpen}>
                                    <h2 className="text-lg font-semibold">Peraturan kos</h2>
                                    <ChevronDown className={cn('size-5 transition-transform', rulesOpen && 'rotate-180')} />
                                </button>
                                {rulesOpen && (
                                    <ul className="list-disc space-y-1.5 px-10 pb-5 text-[15px]">
                                        {property.rules.split('\n').map((r) => (
                                            <li key={r}>{r}</li>
                                        ))}
                                    </ul>
                                )}
                            </section>
                        )}

                        <section className="mt-10">
                            <h2 className="text-xl font-semibold">Lokasi & rute</h2>
                            <p className="mt-1 text-sm text-ink-2">{property.area}. Alamat lengkap ditampilkan setelah pengajuan sewa Anda disetujui pemilik.</p>
                            {nearby.length > 0 && (
                                <ul className="mt-4 grid gap-2 sm:grid-cols-3" aria-label="Dekat dengan">
                                    {nearby.map((a) => (
                                        <li key={a.slug} className="rounded-xl bg-ice px-3.5 py-2.5">
                                            <p className="truncate text-sm font-semibold" title={a.name}>
                                                {a.short_name}
                                            </p>
                                            <p className="text-[13px] text-ink-2">± {distanceLabel(a.meters)} (garis lurus)</p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <RouteMap lat={property.lat} lng={property.lng} approx nearby={nearby} className="mt-4" />
                        </section>

                        <section className="mt-10 flex items-center gap-4 rounded-2xl border border-line bg-surface p-5">
                            <span className="grid size-12 place-items-center rounded-full bg-charcoal text-lg font-semibold text-smoke">{property.owner.first_name.charAt(0)}</span>
                            <div className="flex-1">
                                <p className="font-semibold">Dikelola oleh {property.owner.first_name}</p>
                                <p className="text-sm text-ink-2">Bergabung sejak {date(property.owner.joined)}</p>
                            </div>
                            {property.owner.verified && (
                                <span className="flex items-center gap-1.5 rounded-full bg-success-bg px-3 py-1 text-xs font-semibold text-success">
                                    <BadgeCheck className="size-4" /> Terverifikasi
                                </span>
                            )}
                        </section>
                    </div>

                    {/* Panel harga sticky (desktop) */}
                    <aside className="hidden lg:block">
                        <div className="sticky top-28 rounded-3xl bg-surface p-6 shadow-float">
                            <p className="text-sm text-ink-2">Mulai</p>
                            <p className="font-display text-[32px] leading-tight font-semibold tabular">
                                {rupiah(property.price_from)}
                                <span className="font-sans text-base font-medium text-ink-2">/bulan</span>
                            </p>
                            <dl className="mt-5 space-y-2.5 border-t border-line pt-5 text-[15px]">
                                <div className="flex justify-between">
                                    <dt className="text-ink-2">Deposit</dt>
                                    <dd className="font-semibold tabular">{property.deposit ? rupiah(property.deposit) : 'Tidak ada'}</dd>
                                </div>
                                <div className="flex justify-between gap-4">
                                    <dt className="text-ink-2">Durasi bayar</dt>
                                    <dd className="text-right font-semibold">{property.billing_cycles.map(cycleLabel).join(', ')}</dd>
                                </div>
                            </dl>
                            <Button
                                size="lg"
                                className="mt-6 w-full"
                                disabled={!cheapest || cheapest.available === 0 || (!canApply && !isGuest)}
                                onClick={() => cheapest && startApply(cheapest)}
                            >
                                Ajukan Sewa
                            </Button>
                            <p className="mt-2 text-center text-[13px] text-ink-2">Untuk menyewa kamar: pemilik menyetujui, lalu Anda membayar tagihan pertama.</p>
                            <div className="mt-5 border-t border-line pt-5">
                                <p className="mb-3 text-center text-[13px] text-ink-2">Masih ingin bertanya atau survei dulu?</p>
                                <ContactOwnerButton onClick={startContact} disabled={contactDisabled} size="lg" className="w-full" />
                            </div>
                            <p className="mt-4 flex items-start gap-2 text-[13px] text-ink-2">
                                <ShieldCheck className="mt-0.5 size-4 shrink-0" /> Pembayaran diproses oleh Xendit dan diteruskan langsung ke pemilik kos.
                            </p>
                        </div>
                    </aside>
                </div>
            </div>

            {/* Bar bawah (HP) */}
            <div className="fixed inset-x-0 bottom-0 z-[900] flex items-center justify-between gap-4 border-t border-line bg-surface px-4 py-3 pb-[max(12px,env(safe-area-inset-bottom))] lg:hidden">
                <div>
                    <p className="text-xs text-ink-2">Mulai</p>
                    <p className="font-display text-lg font-semibold tabular">
                        {rupiah(property.price_from)}
                        <span className="font-sans text-xs text-ink-2">/bulan</span>
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <ContactOwnerButton onClick={startContact} disabled={contactDisabled} size="lg" compact />
                    <Button size="lg" disabled={!cheapest || cheapest.available === 0 || (!canApply && !isGuest)} onClick={() => cheapest && startApply(cheapest)}>
                        Ajukan Sewa
                    </Button>
                </div>
            </div>

            <ContactSheet open={contactOpen} onClose={() => setContactOpen(false)} property={property} existingUrl={chat.existing_url} />

            <ApplySheet
                property={property}
                roomType={applyType}
                profileComplete={profileComplete}
                defaults={applyDefaults}
                onClose={() => setApplyType(null)}
                onChangeType={(id) => setApplyType(property.room_types.find((t) => t.id === id) ?? null)}
            />
        </PublicLayout>
    );
}

/**
 * Hubungi pemilik: hanya untuk bertanya atau survei, TIDAK membuat pengajuan sewa.
 * Pengajuan sewa tetap lewat tombol "Ajukan Sewa".
 */
function ContactOwnerButton({
    onClick,
    disabled,
    size,
    className,
    compact,
}: {
    onClick: () => void;
    disabled?: boolean;
    size?: 'lg';
    className?: string;
    /** Bar bawah di HP: hanya ikon di layar sempit supaya tombol Ajukan Sewa tidak terpotong. */
    compact?: boolean;
}) {
    return (
        <Button
            variant="outline"
            size={size}
            className={className}
            onClick={onClick}
            disabled={disabled}
            aria-label="Hubungi pemilik"
            title={disabled ? 'Chat hanya untuk akun pencari kos' : undefined}
        >
            <MessageCircle />
            <span className={cn(compact && 'max-sm:sr-only')}>
                Hubungi<span className="hidden min-[420px]:inline"> Pemilik</span>
            </span>
        </Button>
    );
}

/** Sheet "Hubungi pemilik": kirim pesan di Seatap, atau pilih WhatsApp bila pemilik menyediakannya. */
function ContactSheet({ open, onClose, property, existingUrl }: { open: boolean; onClose: () => void; property: Props['property']; existingUrl: string | null }) {
    const isMobile = useIsMobile();
    const form = useForm({ property_id: property.id, body: '' });

    return (
        <Sheet open={open} onOpenChange={(o) => !o && onClose()}>
            <SheetContent side={isMobile ? 'bottom' : 'right'} className="gap-0 border-0 bg-surface p-0 sm:max-w-md">
                <div className="border-b border-line px-5 py-4 pr-14">
                    <SheetTitle className="font-display text-xl font-semibold">Hubungi pemilik</SheetTitle>
                    <p className="mt-1 text-sm text-ink-2">{property.name}. Pesan ini hanya untuk bertanya; untuk menyewa gunakan Ajukan Sewa.</p>
                </div>
                <div className="grid gap-5 overflow-y-auto px-5 py-5">
                    {existingUrl && (
                        <Link href={existingUrl} className="flex items-center justify-between rounded-xl bg-ice px-4 py-3 text-[15px] font-semibold">
                            Lanjutkan percakapan sebelumnya <ChevronRight className="size-4" />
                        </Link>
                    )}
                    <form
                        className="grid gap-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/akun/pesan', { onSuccess: () => form.reset('body') });
                        }}
                    >
                        <Field label="Chat di Seatap" hint="Pemilik membalas di menu Pesan, dan Anda melihat balasannya di sini." error={form.errors.body}>
                            <Textarea
                                rows={4}
                                maxLength={1000}
                                placeholder="Contoh: Halo, apakah masih ada kamar kosong untuk bulan depan?"
                                value={form.data.body}
                                onChange={(e) => form.setData('body', e.target.value)}
                                aria-invalid={!!form.errors.body}
                            />
                        </Field>
                        <Button type="submit" size="lg" disabled={form.processing || !form.data.body.trim()}>
                            Kirim pesan
                        </Button>
                    </form>
                    {property.whatsapp_url && (
                        <div className="border-t border-line pt-5">
                            <p className="mb-3 text-sm text-ink-2">Lebih suka lewat WhatsApp?</p>
                            <Button asChild variant="outline" size="lg" className="w-full">
                                <a href={property.whatsapp_url} target="_blank" rel="noopener noreferrer">
                                    <MessageCircle /> Buka WhatsApp
                                </a>
                            </Button>
                        </div>
                    )}
                </div>
            </SheetContent>
        </Sheet>
    );
}

function toISO(d: Date) {
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

/** Formulir Ajukan Sewa: sheet dari bawah (HP) / samping (desktop). PRD SEWA-01, UI/UX Brief 7.7. */
function ApplySheet({
    property,
    roomType,
    profileComplete,
    defaults,
    onClose,
    onChangeType,
}: {
    property: Props['property'];
    roomType: RoomType | null;
    profileComplete: boolean;
    defaults: Props['applyDefaults'];
    onClose: () => void;
    onChangeType: (id: string) => void;
}) {
    const isMobile = useIsMobile();
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const maxDate = new Date();
    maxDate.setDate(maxDate.getDate() + 60);

    const form = useForm({
        room_type_id: roomType?.id ?? '',
        // Isian awal dari preferensi pencarian (tanggal mulai dan durasi bayar), bila ada.
        move_in_date: defaults.move_in ?? toISO(tomorrow),
        cycle_months: String(defaults.cycle ?? property.billing_cycles[0] ?? 1),
        message: '',
        gender: '',
        occupation: '',
        emergency_contact_name: '',
        emergency_contact_phone: '',
    });

    const type = roomType;
    const cycle = Number(form.data.cycle_months);
    const rent = type ? (cycle === 12 && type.yearly_price ? type.yearly_price : type.monthly_price * cycle) : 0;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({ ...data, room_type_id: type?.id ?? '' }));
        form.post('/akun/pengajuan', { onSuccess: onClose });
    };

    return (
        <Sheet open={!!roomType} onOpenChange={(o) => !o && onClose()}>
            <SheetContent side={isMobile ? 'bottom' : 'right'} className="gap-0 border-0 bg-surface p-0 sm:max-w-md">
                <div className="border-b border-line px-6 py-5">
                    <SheetTitle className="font-display text-xl font-semibold">Ajukan sewa</SheetTitle>
                    <p className="mt-1 text-sm text-ink-2">{property.name}</p>
                </div>
                <form onSubmit={submit} className="grid gap-5 overflow-y-auto px-6 py-6">
                    {(form.errors.room_type_id || (form.errors as Record<string, string>).profile) && (
                        <p className="rounded-xl bg-danger-bg px-4 py-3 text-sm text-danger" role="alert">
                            {form.errors.room_type_id ?? (form.errors as Record<string, string>).profile}
                        </p>
                    )}
                    <Field label="Tipe kamar">
                        <NativeSelect value={type?.id ?? ''} onChange={(e) => onChangeType(e.target.value)}>
                            {property.room_types
                                .filter((t) => t.available > 0)
                                .map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.name} · {rupiah(t.monthly_price)}/bulan
                                    </option>
                                ))}
                        </NativeSelect>
                    </Field>
                    <Field label="Tanggal mulai sewa" htmlFor="move_in_date" error={form.errors.move_in_date} hint="Paling cepat besok, paling lambat 60 hari ke depan.">
                        <Input
                            id="move_in_date"
                            type="date"
                            min={toISO(tomorrow)}
                            max={toISO(maxDate)}
                            value={form.data.move_in_date}
                            onChange={(e) => form.setData('move_in_date', e.target.value)}
                        />
                    </Field>
                    <Field label="Durasi pembayaran" error={form.errors.cycle_months}>
                        <div className="flex flex-wrap gap-2">
                            {property.billing_cycles.map((c) => (
                                <button
                                    key={c}
                                    type="button"
                                    aria-pressed={cycle === c}
                                    onClick={() => form.setData('cycle_months', String(c))}
                                    className={cn(
                                        'h-10 rounded-full border px-4 text-sm font-semibold',
                                        cycle === c ? 'border-charcoal bg-charcoal text-smoke' : 'border-line hover:border-line-strong',
                                    )}
                                >
                                    {c === 1 ? '1 bulan' : c === 12 ? '12 bulan' : `${c} bulan`}
                                </button>
                            ))}
                        </div>
                    </Field>

                    {!profileComplete && (
                        <fieldset className="grid gap-4 rounded-2xl bg-ice p-4">
                            <legend className="sr-only">Lengkapi profil</legend>
                            <p className="text-sm font-semibold">Lengkapi profil Anda sekali saja sebelum mengajukan sewa.</p>
                            <div className="grid grid-cols-2 gap-3">
                                <Field label="Jenis kelamin">
                                    <NativeSelect value={form.data.gender} onChange={(e) => form.setData('gender', e.target.value)}>
                                        <option value="">Pilih</option>
                                        <option value="laki_laki">Laki-laki</option>
                                        <option value="perempuan">Perempuan</option>
                                    </NativeSelect>
                                </Field>
                                <Field label="Pekerjaan">
                                    <NativeSelect value={form.data.occupation} onChange={(e) => form.setData('occupation', e.target.value)}>
                                        <option value="">Pilih</option>
                                        <option value="mahasiswa">Mahasiswa</option>
                                        <option value="pekerja">Pekerja</option>
                                        <option value="lainnya">Lainnya</option>
                                    </NativeSelect>
                                </Field>
                            </div>
                            <Field label="Nama kontak darurat">
                                <Input
                                    value={form.data.emergency_contact_name}
                                    onChange={(e) => form.setData('emergency_contact_name', e.target.value)}
                                    placeholder="cth: Ibu Sari"
                                />
                            </Field>
                            <Field label="Nomor kontak darurat">
                                <Input
                                    inputMode="tel"
                                    value={form.data.emergency_contact_phone}
                                    onChange={(e) => form.setData('emergency_contact_phone', e.target.value)}
                                    placeholder="08xxxxxxxxxx"
                                />
                            </Field>
                        </fieldset>
                    )}

                    <Field label="Catatan untuk pemilik (opsional)" error={form.errors.message}>
                        <Textarea
                            value={form.data.message}
                            onChange={(e) => form.setData('message', e.target.value)}
                            placeholder="cth: Saya mahasiswi baru, ingin survei kamar hari Sabtu."
                            className="min-h-20"
                        />
                    </Field>

                    <div className="rounded-2xl border border-line p-4">
                        <p className="text-sm font-semibold">Perkiraan tagihan pertama</p>
                        <dl className="mt-3 space-y-2 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-ink-2">Sewa {cycleLabel(cycle).toLowerCase()}</dt>
                                <dd className="tabular">{rupiah(rent)}</dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-ink-2">Deposit</dt>
                                <dd className="tabular">{rupiah(property.deposit)}</dd>
                            </div>
                            <div className="flex justify-between border-t border-line pt-2 text-base font-semibold">
                                <dt>Total</dt>
                                <dd className="tabular">{rupiah(rent + property.deposit)}</dd>
                            </div>
                        </dl>
                        <p className="mt-3 text-[13px] text-ink-2">Tagihan baru terbit setelah pemilik menyetujui pengajuan Anda.</p>
                    </div>

                    <Button type="submit" size="lg" loading={form.processing}>
                        Kirim pengajuan
                    </Button>
                </form>
            </SheetContent>
        </Sheet>
    );
}
