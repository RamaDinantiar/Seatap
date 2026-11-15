import { Link, router } from '@inertiajs/react';
import { Seo, type SeoData } from '@/components/seo/seo';
import { List, LocateFixed, Map as MapIcon, Search, SlidersHorizontal, X } from 'lucide-react';
import { useCallback, useState } from 'react';
import { LocationAutocomplete } from '@/components/public/location-autocomplete';
import { PropertyCard } from '@/components/public/property-card';
import { PropertyMap } from '@/components/public/lazy-maps';
import { EmptyState } from '@/components/shared/empty-state';
import { MoneyInput } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { NativeSelect } from '@/components/ui/input';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import type { PropertyCard as Card } from '@/types';

type Filters = Partial<Record<'lokasi' | 'area' | 'lat' | 'lng' | 'radius' | 'tipe' | 'harga_min' | 'harga_maks' | 'urut' | 'penuh' | 'eksklusif' | 'durasi', string>> & {
    fasilitas?: string[];
};

type Props = {
    filters: Filters;
    center: { lat: number; lng: number; label: string } | null;
    /** Tidak ada kos dalam radius: hasil berisi kos terdekat. */
    expanded?: { radius_km: number; nearest_km: number; nearest_name: string; nearest_place: string } | null;
    total: number;
    page: number;
    lastPage: number;
    items: Card[];
    markers: { slug: string; name: string; lat: number; lng: number; price: number }[];
    facilityOptions: { id: number; name: string; scope: string }[];
    areaOptions: { slug: string; name: string; short_name: string }[];
    seo: SeoData;
    /** Hanya di /akun/cari tanpa filter, bila pencari punya preferensi tersimpan. */
    preference?: { summary: string[]; url: string } | null;
};

const SORTS = [
    ['relevan', 'Paling relevan'],
    ['termurah', 'Harga termurah'],
    ['termahal', 'Harga termahal'],
    ['terdekat', 'Terdekat'],
    ['terbaru', 'Terbaru'],
];

const TYPES = [
    ['', 'Semua'],
    ['putra', 'Putra'],
    ['putri', 'Putri'],
    ['campur', 'Campur'],
];

/** Hasil pencarian: daftar kiri + peta kanan (desktop), tombol Peta mengambang (HP). UI/UX Brief 8. */
export default function SearchPage(props: Props) {
    return (
        <PublicLayout footer={false}>
            <SearchView {...props} basePath="/cari" />
        </PublicLayout>
    );
}

/**
 * Isi halaman pencarian, dipakai di halaman publik (/cari) dan di area akun pencari (/akun/cari).
 * `inAccount`: header akun sticky (bukan navbar mengambang) dan ada bottom navigation di HP.
 */
export function SearchView({
    filters,
    center,
    expanded,
    total,
    page,
    lastPage,
    items,
    markers,
    facilityOptions,
    seo,
    preference,
    basePath,
    inAccount = false,
}: Props & { basePath: string; inAccount?: boolean }) {
    const [location, setLocation] = useState(filters.lokasi ?? '');
    const [hovered, setHovered] = useState<string | null>(null);
    const [showMap, setShowMap] = useState(false);
    const [filterOpen, setFilterOpen] = useState(false);
    const [locating, setLocating] = useState(false);
    const [movedCenter, setMovedCenter] = useState<{ lat: number; lng: number } | null>(null);

    // Filter tersimpan di URL agar bisa dibagikan (PRD PUB-01 KP7).
    const apply = (patch: Partial<Filters>) => {
        const next: Record<string, unknown> = { ...filters, ...patch };
        delete next.halaman;
        Object.keys(next).forEach(
            (k) => (next[k] === '' || next[k] === undefined || next[k] === null || (Array.isArray(next[k]) && !(next[k] as unknown[]).length)) && delete next[k],
        );
        router.get(basePath, next as Record<string, string>, { preserveScroll: true });
    };

    const onMoveEnd = useCallback((c: { lat: number; lng: number }) => setMovedCenter(c), []);

    const submitLocation = (e: React.FormEvent) => {
        e.preventDefault();
        apply({ lokasi: location, area: undefined, lat: undefined, lng: undefined });
    };

    const activeFilterCount = [filters.harga_min, filters.harga_maks, filters.radius, filters.penuh, filters.eksklusif].filter(Boolean).length + (filters.fasilitas?.length ?? 0);

    return (
        <>
            <Seo seo={seo} />
            <div className={inAccount ? 'pt-5 md:pt-6' : 'pt-24 md:pt-28'}>
                {/* Bar pencarian & filter */}
                <div className="container-page max-w-none">
                    <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
                        <form onSubmit={submitLocation} className="relative flex-1 lg:max-w-md" role="search">
                            <Search className="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-ink-2" />
                            <LocationAutocomplete
                                value={location}
                                onChange={setLocation}
                                onPick={(p) => {
                                    setLocation(p.params.lokasi ?? p.label);
                                    apply({ lokasi: p.params.lokasi, area: p.params.area, lat: p.params.lat, lng: p.params.lng });
                                }}
                                placeholder="Kampus, kantor, stasiun, jalan, atau kota"
                                aria-label="Lokasi"
                                className="h-12 w-full rounded-full border border-line bg-surface pr-28 pl-11 text-[15px] outline-none focus:border-charcoal"
                            />
                            <Button type="submit" className="absolute top-1 right-1 h-10 rounded-full px-5">
                                Cari
                            </Button>
                        </form>
                        <div className="scrollbar-none flex gap-2 overflow-x-auto">
                            <div className="flex shrink-0 rounded-full bg-ice p-1" role="radiogroup" aria-label="Tipe kos">
                                {TYPES.map(([value, label]) => (
                                    <button
                                        key={value}
                                        role="radio"
                                        aria-checked={(filters.tipe ?? '') === value}
                                        onClick={() => apply({ tipe: value })}
                                        className={cn(
                                            'h-10 rounded-full px-4 text-sm font-semibold',
                                            (filters.tipe ?? '') === value ? 'bg-charcoal text-smoke' : 'text-ink-2 hover:text-ink',
                                        )}
                                    >
                                        {label}
                                    </button>
                                ))}
                            </div>
                            <Button variant="outline" className="h-12 shrink-0 rounded-full" onClick={() => setFilterOpen(true)}>
                                <SlidersHorizontal /> Filter
                                {activeFilterCount > 0 && (
                                    <span className="grid size-5 place-items-center rounded-full bg-charcoal text-[11px] text-smoke">{activeFilterCount}</span>
                                )}
                            </Button>
                            <NativeSelect
                                value={filters.urut ?? 'relevan'}
                                onChange={(e) => apply({ urut: e.target.value })}
                                className="h-12 w-auto shrink-0 rounded-full"
                                aria-label="Urutkan"
                            >
                                {SORTS.map(([v, l]) => (
                                    <option key={v} value={v} disabled={v === 'terdekat' && !center}>
                                        {l}
                                    </option>
                                ))}
                            </NativeSelect>
                        </div>
                    </div>
                </div>

                <div className="mt-5 grid lg:grid-cols-[minmax(0,1fr)_minmax(0,0.9fr)] xl:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
                    {/* Daftar */}
                    <section className={cn('px-4 pb-24 sm:px-6 lg:pr-4 lg:pl-8', showMap && 'hidden lg:block')} aria-live="polite">
                        {expanded && (
                            <p className="mb-4 rounded-2xl bg-warning-bg px-4 py-3 text-[14px] text-warning" role="status">
                                Belum ada kos dalam {expanded.radius_km} km dari {center?.label ?? 'lokasi ini'}. Menampilkan kos terdekat: {expanded.nearest_name}
                                {expanded.nearest_place ? ` (${expanded.nearest_place})` : ''}, {expanded.nearest_km} km dari sini.
                            </p>
                        )}
                        {preference && (
                            <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-ice px-4 py-3">
                                <p className="text-[14px] text-ink-2">
                                    <span className="font-semibold text-ink">Preferensi Anda:</span> {preference.summary.join(' · ')}
                                </p>
                                <Button asChild size="sm">
                                    <Link href={preference.url}>Terapkan preferensi</Link>
                                </Button>
                            </div>
                        )}
                        <div className="mb-4 flex items-baseline justify-between gap-3">
                            <h1 className="font-display text-xl font-medium tracking-normal md:text-[22px]">
                                {total} kos ditemukan{center ? ` di sekitar ${center.label}` : filters.lokasi ? ` untuk "${filters.lokasi}"` : ''}
                            </h1>
                            {!filters.penuh && <p className="hidden text-[13px] text-ink-2 md:block">Hanya kos dengan kamar tersedia</p>}
                        </div>
                        {items.length === 0 ? (
                            <EmptyState
                                icon={<Search />}
                                title="Belum ada kos yang cocok"
                                action={
                                    <Button variant="outline" onClick={() => router.get(basePath)}>
                                        Hapus semua filter
                                    </Button>
                                }
                            >
                                Coba perluas area pencarian, ubah rentang harga, atau kurangi filter fasilitas.
                            </EmptyState>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2">
                                {items.map((p, i) => (
                                    <PropertyCard key={p.id} property={p} active={hovered === p.slug} onHover={setHovered} priority={i < 2} />
                                ))}
                            </div>
                        )}
                        {lastPage > 1 && (
                            <nav className="mt-8 flex items-center justify-center gap-2" aria-label="Halaman">
                                {Array.from({ length: lastPage }, (_, i) => i + 1).map((n) => (
                                    <Link
                                        key={n}
                                        href={basePath}
                                        data={{ ...filters, halaman: n }}
                                        preserveScroll
                                        className={cn(
                                            'grid size-10 place-items-center rounded-xl text-sm font-semibold',
                                            n === page ? 'bg-charcoal text-smoke' : 'bg-surface hover:bg-ice',
                                        )}
                                    >
                                        {n}
                                    </Link>
                                ))}
                            </nav>
                        )}
                    </section>

                    {/* Peta */}
                    <section
                        data-lenis-prevent
                        className={cn(
                            'relative lg:sticky lg:block lg:pr-8 lg:pb-6',
                            inAccount ? 'h-[calc(100vh-200px)] lg:top-[84px] lg:h-[calc(100vh-100px)]' : 'h-[calc(100vh-140px)] lg:top-[120px] lg:h-[calc(100vh-136px)]',
                            showMap ? 'block px-4 pb-24' : 'hidden',
                        )}
                    >
                        <div className="relative size-full overflow-hidden rounded-[28px] border border-ice">
                            <PropertyMap className="absolute inset-0" markers={markers} center={center} activeSlug={hovered} onMoveEnd={onMoveEnd} />
                            {movedCenter && (
                                <Button
                                    className="absolute top-4 left-1/2 z-[500] -translate-x-1/2 rounded-full shadow-pop"
                                    onClick={() => {
                                        apply({ lat: String(movedCenter.lat), lng: String(movedCenter.lng), lokasi: 'Area peta', area: undefined, radius: filters.radius ?? '5' });
                                        setMovedCenter(null);
                                    }}
                                >
                                    <Search /> Cari di area ini
                                </Button>
                            )}
                            {/* Kos di sekitar lokasi pengguna saat ini (izin lokasi browser). */}
                            <Button
                                variant="outline"
                                className="absolute right-4 bottom-4 z-[500] rounded-full bg-surface shadow-pop"
                                disabled={locating}
                                onClick={() => {
                                    if (!('geolocation' in navigator)) return;
                                    setLocating(true);
                                    navigator.geolocation.getCurrentPosition(
                                        (pos) => {
                                            setLocating(false);
                                            apply({
                                                lat: String(pos.coords.latitude),
                                                lng: String(pos.coords.longitude),
                                                lokasi: 'Lokasi Anda',
                                                area: undefined,
                                                radius: filters.radius ?? '3',
                                            });
                                        },
                                        () => setLocating(false),
                                        { enableHighAccuracy: true, timeout: 10000 },
                                    );
                                }}
                            >
                                <LocateFixed /> {locating ? 'Mencari lokasi…' : 'Dekat saya'}
                            </Button>
                        </div>
                    </section>
                </div>

                {/* Tombol mengambang Peta/Daftar di HP */}
                <Button
                    className={cn(
                        'fixed left-1/2 z-[900] h-12 -translate-x-1/2 rounded-full px-6 shadow-pop lg:hidden',
                        inAccount ? 'bottom-[calc(5rem+env(safe-area-inset-bottom))]' : 'bottom-6',
                    )}
                    onClick={() => setShowMap((v) => !v)}
                >
                    {showMap ? <List /> : <MapIcon />} {showMap ? 'Daftar' : 'Peta'}
                </Button>
            </div>

            <FilterSheet open={filterOpen} onOpenChange={setFilterOpen} filters={filters} facilityOptions={facilityOptions} onApply={apply} />
        </>
    );
}

function FilterSheet({
    open,
    onOpenChange,
    filters,
    facilityOptions,
    onApply,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    filters: Filters;
    facilityOptions: Props['facilityOptions'];
    onApply: (patch: Partial<Filters>) => void;
}) {
    const [min, setMin] = useState<number | ''>(filters.harga_min ? Number(filters.harga_min) : '');
    const [max, setMax] = useState<number | ''>(filters.harga_maks ? Number(filters.harga_maks) : '');
    const [radius, setRadius] = useState(filters.radius ?? '');
    const [facilities, setFacilities] = useState<string[]>(filters.fasilitas ?? []);
    const [full, setFull] = useState(!!filters.penuh);
    const [exclusive, setExclusive] = useState(!!filters.eksklusif);

    const toggle = (id: string) => setFacilities((f) => (f.includes(id) ? f.filter((x) => x !== id) : [...f, id]));

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent side="right" showCloseButton={false} className="w-full gap-0 border-0 bg-surface p-0 sm:max-w-md">
                <div className="flex items-center justify-between border-b border-line px-6 py-4">
                    <SheetTitle className="font-display text-xl font-semibold">Filter</SheetTitle>
                    <button onClick={() => onOpenChange(false)} className="grid size-10 place-items-center rounded-xl hover:bg-ice" aria-label="Tutup">
                        <X className="size-5" />
                    </button>
                </div>
                <div className="flex-1 space-y-7 overflow-y-auto px-6 py-6">
                    <fieldset>
                        <legend className="text-[15px] font-semibold">Harga per bulan</legend>
                        <div className="mt-3 grid grid-cols-2 gap-3">
                            <MoneyInput value={min} onChange={setMin} placeholder="Minimum" />
                            <MoneyInput value={max} onChange={setMax} placeholder="Maksimum" />
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend className="text-[15px] font-semibold">Jarak maksimum</legend>
                        <div className="mt-3 flex flex-wrap gap-2">
                            {['', '1', '2', '5', '10'].map((r) => (
                                <Chip key={r} active={radius === r} onClick={() => setRadius(r)}>
                                    {r ? `${r} km` : 'Bebas'}
                                </Chip>
                            ))}
                        </div>
                    </fieldset>
                    {(['kamar', 'umum'] as const).map((scope) => (
                        <fieldset key={scope}>
                            <legend className="text-[15px] font-semibold">{scope === 'kamar' ? 'Fasilitas kamar' : 'Fasilitas umum'}</legend>
                            <div className="mt-3 flex flex-wrap gap-2">
                                {facilityOptions
                                    .filter((f) => f.scope === scope)
                                    .map((f) => (
                                        <Chip key={f.id} active={facilities.includes(String(f.id))} onClick={() => toggle(String(f.id))}>
                                            {f.name}
                                        </Chip>
                                    ))}
                            </div>
                        </fieldset>
                    ))}
                    <label className="flex items-center justify-between gap-4">
                        <span className="text-[15px] font-semibold">Hanya kos eksklusif</span>
                        <input type="checkbox" className="size-5 accent-charcoal" checked={exclusive} onChange={(e) => setExclusive(e.target.checked)} />
                    </label>
                    <label className="flex items-center justify-between gap-4">
                        <span>
                            <span className="block text-[15px] font-semibold">Tampilkan juga yang penuh</span>
                            <span className="text-[13px] text-ink-2">Secara bawaan hanya kos dengan kamar tersedia yang ditampilkan.</span>
                        </span>
                        <input type="checkbox" className="size-5 accent-charcoal" checked={full} onChange={(e) => setFull(e.target.checked)} />
                    </label>
                </div>
                <div className="grid grid-cols-2 gap-3 border-t border-line px-6 py-4">
                    <Button
                        variant="outline"
                        size="lg"
                        onClick={() => {
                            setMin('');
                            setMax('');
                            setRadius('');
                            setFacilities([]);
                            setFull(false);
                            setExclusive(false);
                        }}
                    >
                        Atur ulang
                    </Button>
                    <Button
                        size="lg"
                        onClick={() => {
                            onApply({
                                harga_min: min ? String(min) : '',
                                harga_maks: max ? String(max) : '',
                                radius,
                                fasilitas: facilities,
                                penuh: full ? '1' : '',
                                eksklusif: exclusive ? '1' : '',
                            });
                            onOpenChange(false);
                        }}
                    >
                        Terapkan
                    </Button>
                </div>
            </SheetContent>
        </Sheet>
    );
}

function Chip({ active, onClick, children }: { active: boolean; onClick: () => void; children: React.ReactNode }) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'h-9 rounded-full border px-4 text-sm font-medium transition-colors',
                active ? 'border-charcoal bg-charcoal text-smoke' : 'border-line bg-surface hover:border-line-strong',
            )}
        >
            {children}
        </button>
    );
}
