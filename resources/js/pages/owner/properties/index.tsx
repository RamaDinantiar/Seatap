import { Head, Link } from '@inertiajs/react';
import { Building2, Plus } from 'lucide-react';
import { EmptyState } from '@/components/shared/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import type { Status } from '@/types';
import { responsive } from '@/lib/image';

type Row = {
    id: string;
    name: string;
    slug: string;
    photo: string | null;
    gender: Status;
    status: Status;
    area: string;
    rooms_total: number;
    room_types: number;
    counts: { tersedia: number; dipesan: number; terisi: number; maintenance: number };
    occupancy: number;
};

/** Daftar properti (UI/UX Brief 6.2). */
export default function PropertiesIndex({ properties }: { properties: Row[] }) {
    return (
        <>
            <Head title="Properti" />
            <PageHeader
                title="Properti"
                description="Bangunan kos yang Anda kelola di Seatap."
                actions={
                    <Button asChild>
                        <Link href="/pemilik/properti/tambah">
                            <Plus /> Tambah properti
                        </Link>
                    </Button>
                }
            />
            {properties.length === 0 ? (
                <EmptyState
                    icon={<Building2 />}
                    className="bg-surface"
                    action={
                        <Button asChild>
                            <Link href="/pemilik/properti/tambah">Tambah properti</Link>
                        </Button>
                    }
                >
                    Mulai dengan menambahkan properti pertama Anda.
                </EmptyState>
            ) : (
                <div className="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                    {properties.map((p) => (
                        <article key={p.id} className="overflow-hidden rounded-2xl bg-surface">
                            <div className="relative aspect-[16/8] bg-ice">
                                {p.photo && (
                                    <img
                                        {...responsive(p.photo, '(min-width: 1280px) 33vw, (min-width: 768px) 50vw, 100vw')}
                                        loading="lazy"
                                        alt={`Tampak ${p.name}`}
                                        className="size-full object-cover"
                                    />
                                )}
                                <StatusBadge status={p.status} className="absolute top-3 left-3" />
                            </div>
                            <div className="p-5">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <h2 className="truncate text-lg font-semibold">{p.name}</h2>
                                        <p className="truncate text-sm text-ink-2">
                                            Kos {p.gender.label} · {p.area}
                                        </p>
                                    </div>
                                    <div className="text-right">
                                        <p className="font-display text-2xl font-semibold tabular">{p.occupancy}%</p>
                                        <p className="text-xs text-ink-2">okupansi</p>
                                    </div>
                                </div>
                                <div className="mt-4 flex h-2 overflow-hidden rounded-full bg-ice" aria-hidden="true">
                                    <span className="bg-charcoal" style={{ width: `${(p.counts.terisi / Math.max(1, p.rooms_total)) * 100}%` }} />
                                    <span className="bg-info" style={{ width: `${(p.counts.dipesan / Math.max(1, p.rooms_total)) * 100}%` }} />
                                    <span className="bg-warning" style={{ width: `${(p.counts.maintenance / Math.max(1, p.rooms_total)) * 100}%` }} />
                                </div>
                                <p className="mt-2 text-[13px] text-ink-2">
                                    {p.rooms_total} kamar · {p.counts.terisi} terisi · {p.counts.tersedia} tersedia · {p.counts.maintenance} maintenance
                                </p>
                                <div className="mt-4 flex gap-2">
                                    <Button asChild variant="outline" className="flex-1">
                                        <Link href={`/pemilik/kamar?properti=${p.id}`}>Lihat kamar</Link>
                                    </Button>
                                    <Button asChild className="flex-1">
                                        <Link href={`/pemilik/properti/${p.id}`}>Kelola</Link>
                                    </Button>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </>
    );
}
