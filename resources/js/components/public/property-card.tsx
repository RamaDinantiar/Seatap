import { Link } from '@inertiajs/react';
import { ArrowUpRight, BedDouble, MapPin, Maximize2, ShowerHead } from 'lucide-react';
import { FavoriteButton } from '@/components/public/favorite-button';
import { FacilityIcon } from '@/components/shared/facility-icon';
import { rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { PropertyCard as Card } from '@/types';
import { responsive } from '@/lib/image';

export function AvailabilityLabel({ count, className }: { count: number; className?: string }) {
    if (count <= 0) {
        return <span className={cn('rounded-full bg-ice px-2 py-0.5 text-[12px] font-semibold text-ink-2', className)}>Penuh</span>;
    }

    // "Sisa 1 kamar" saat sisa 1–2 kamar (PRD PUB-02 KP2).
    const low = count <= 2;

    return (
        <span className={cn('rounded-full px-2 py-0.5 text-[12px] font-semibold', low ? 'bg-warning-bg text-warning' : 'bg-success-bg text-success', className)}>
            {low ? `Sisa ${count} kamar` : `${count} kamar tersedia`}
        </span>
    );
}

/** Kartu hasil pencarian (Figma: "Group 7"): foto, harga, nama, area, fasilitas. */
export function PropertyCard({ property, active, onHover, priority }: { property: Card; active?: boolean; onHover?: (slug: string | null) => void; priority?: boolean }) {
    const hasBathroom = property.facilities.some((f) => f.name === 'Kamar mandi dalam');

    return (
        <Link
            href={`/kos/${property.slug}`}
            onMouseEnter={() => onHover?.(property.slug)}
            onMouseLeave={() => onHover?.(null)}
            className={cn(
                // @container: isi kartu menyesuaikan lebar kartu sendiri (kolom sempit di beranda vs. halaman Cari).
                'group @container flex h-full flex-col rounded-xl bg-[#fdfefe] p-1.5 transition-[box-shadow,translate] duration-300 ease-[cubic-bezier(0.2,0,0,1)] hover:-translate-y-0.5 hover:shadow-float',
                active && 'ring-2 ring-charcoal',
            )}
        >
            <div className="relative aspect-[237/140] shrink-0 overflow-hidden rounded-[10px] bg-ice">
                {property.photo && (
                    <img
                        {...responsive(property.photo, '(min-width: 1280px) 300px, (min-width: 768px) 45vw, 100vw')}
                        alt={`Tampak ${property.name}`}
                        // Kartu pertama di layar adalah kandidat LCP: jangan ditunda (TRD 14).
                        loading={priority ? 'eager' : 'lazy'}
                        fetchPriority={priority ? 'high' : undefined}
                        className="size-full object-cover transition-[scale] duration-500 ease-[cubic-bezier(0.2,0,0,1)] group-hover:scale-[1.05]"
                    />
                )}
                <div className="absolute top-2 left-2 flex gap-1">
                    <span className="rounded-full bg-charcoal/85 px-2.5 py-1 text-[11px] font-semibold text-smoke backdrop-blur">{property.gender.label}</span>
                    {property.is_exclusive && <span className="rounded-full bg-smoke/90 px-2.5 py-1 text-[11px] font-semibold text-ink">Eksklusif</span>}
                </div>
                <FavoriteButton propertyId={property.id} active={property.is_favorite} className="absolute top-2 right-2" />
            </div>
            <div className="flex flex-1 flex-col px-2 pt-3 pb-1.5">
                <div className="flex items-center justify-between gap-2">
                    <p className="min-w-0 truncate font-display text-[18px] leading-none font-semibold tabular @[280px]:text-[20px]">
                        {rupiah(property.price_from)}
                        <span className="ml-0.5 font-sans text-[12px] font-medium text-ink-2">/bln</span>
                    </p>
                    {/* Kartu sempit: pil diganti tombol bulat panah agar tidak patah dua baris. */}
                    <span className="grid size-7 shrink-0 place-items-center rounded-full bg-[#d9d9d9] text-ink transition-colors group-hover:bg-charcoal group-hover:text-smoke @[280px]:hidden">
                        <ArrowUpRight className="size-3.5" aria-hidden="true" />
                    </span>
                    <span className="hidden shrink-0 rounded-full bg-[#d9d9d9] px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap text-ink transition-colors group-hover:bg-charcoal group-hover:text-smoke @[280px]:inline">
                        Lebih Detail
                    </span>
                </div>
                <h3 className="mt-2.5 truncate font-sans text-[15px] leading-snug font-semibold tracking-normal">{property.name}</h3>
                <p className="mt-1 flex items-center gap-1 text-[12px] font-medium text-ink-2">
                    <MapPin className="size-3 shrink-0" />
                    <span className="truncate">
                        {property.district === property.city ? property.city : `${property.district}, ${property.city}`}
                        {property.distance_km !== null && ` · ${property.distance_km.toLocaleString('id-ID')} km`}
                    </span>
                </p>
                <div className="mt-2.5 flex">
                    <AvailabilityLabel count={property.available_rooms} />
                </div>
                <div className="mt-auto pt-3">
                    <div className="flex items-center gap-3 border-t border-charcoal pt-2.5 text-[12px] font-medium whitespace-nowrap text-ink-2">
                        <span className="flex shrink-0 items-center gap-1">
                            <BedDouble className="size-4" strokeWidth={1.5} /> Kasur
                        </span>
                        {hasBathroom ? (
                            <span className="flex min-w-0 items-center gap-1">
                                <ShowerHead className="size-4 shrink-0" strokeWidth={1.5} /> <span className="truncate">KM Dalam</span>
                            </span>
                        ) : (
                            property.facilities[0] && (
                                <span className="flex min-w-0 items-center gap-1">
                                    <FacilityIcon name={property.facilities[0].icon} className="size-4 shrink-0" /> <span className="truncate">{property.facilities[0].name}</span>
                                </span>
                            )
                        )}
                        {property.size_m2 && (
                            <span className="ml-auto flex shrink-0 items-center gap-1">
                                <Maximize2 className="size-3.5" strokeWidth={1.5} /> {property.size_m2} m²
                            </span>
                        )}
                    </div>
                </div>
            </div>
        </Link>
    );
}

/**
 * Kartu "Kos Siap Huni" (Figma: "Group 24"): foto tinggi dengan panel bawah.
 * Catatan Figma: "Ketika di hover kotak menjadi gelap dan gambar nya juga".
 */
export function FeaturedCard({ property }: { property: Card }) {
    return (
        <Link
            href={`/kos/${property.slug}`}
            className="group relative block aspect-[371/481] overflow-hidden rounded-[32px] bg-charcoal transition-[translate,box-shadow] duration-500 ease-[cubic-bezier(0.2,0,0,1)] hover:-translate-y-1.5 hover:shadow-[0_28px_56px_rgba(37,37,37,0.25)]"
        >
            {property.photo && (
                <img
                    {...responsive(property.photo, '(min-width: 768px) 33vw, 100vw')}
                    alt={`Tampak ${property.name}`}
                    loading="lazy"
                    className="absolute inset-0 size-full object-cover transition-[filter,scale] duration-700 ease-[cubic-bezier(0.2,0,0,1)] group-hover:scale-[1.06] group-hover:brightness-[0.45] group-hover:grayscale"
                />
            )}
            <div className="absolute top-4 left-4 flex gap-1.5">
                <span className="rounded-full bg-smoke/90 px-3 py-1 text-xs font-semibold text-ink">{property.gender.label}</span>
                <AvailabilityLabel count={property.available_rooms} className="px-3 py-1 text-xs" />
            </div>
            <FavoriteButton propertyId={property.id} active={property.is_favorite} className="absolute top-4 right-4" />
            <div className="absolute inset-x-3 bottom-3 rounded-[22px] bg-[rgba(37,37,37,0.35)] p-4 backdrop-blur-md transition-colors duration-500 group-hover:bg-charcoal">
                <h3 className="truncate text-[22px] leading-tight font-semibold text-white">{property.name}</h3>
                <p className="mt-1.5 flex min-w-0 items-center gap-1.5 text-xs font-medium text-white/90">
                    <MapPin className="size-3.5 shrink-0" />
                    <span className="truncate">{property.area}</span>
                </p>
                <p className="mt-1 text-sm font-semibold text-white tabular">Mulai {rupiah(property.price_from)}/bulan</p>
                <span className="mt-3 flex h-[42px] items-center justify-center rounded-full bg-charcoal text-sm font-medium text-white transition-colors group-hover:bg-smoke group-hover:text-ink">
                    Lebih Detail
                </span>
            </div>
        </Link>
    );
}
