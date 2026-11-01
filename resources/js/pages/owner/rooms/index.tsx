import { Head, Link, router, useForm } from '@inertiajs/react';
import { LayoutGrid, List, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { applyQuery, PropertyFilter } from '@/components/owner/filters';
import { EmptyState } from '@/components/shared/empty-state';
import { Field } from '@/components/shared/field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input, NativeSelect } from '@/components/ui/input';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { PropertyOption, Status } from '@/types';

type Room = {
    id: string;
    number: string;
    floor: number | null;
    status: Status;
    type: string;
    property: string;
    property_id: string;
    price: number;
    tenant: string | null;
    tenancy_id: string | null;
    last_invoice: { period: string; status: Status; total: number } | null;
};

type Props = {
    filters: { properti: string | null; status: string | null; tipe: string | null };
    properties: PropertyOption[];
    roomTypes: { id: string; name: string; property_id: string; property: string }[];
    rooms: Room[];
};

const STATUS_FILTERS = [
    ['', 'Semua status'],
    ['tersedia', 'Tersedia'],
    ['dipesan', 'Dipesan'],
    ['terisi', 'Terisi'],
    ['maintenance', 'Maintenance'],
];

const TILE: Record<string, string> = {
    tersedia: 'bg-success-bg text-success border-success/20',
    dipesan: 'bg-info-bg text-info border-info/20',
    terisi: 'bg-charcoal text-smoke border-charcoal',
    maintenance: 'bg-warning-bg text-warning border-warning/20',
};

/** Kamar: grid denah per lantai + tabel, panel samping, tambah massal (UI/UX Brief 6.3). */
export default function RoomsIndex({ filters, properties, roomTypes, rooms }: Props) {
    const [view, setView] = useState<'grid' | 'table'>('grid');
    const [selected, setSelected] = useState<Room | null>(null);
    const [bulkOpen, setBulkOpen] = useState(false);

    const grouped = useMemo(() => {
        const map = new Map<string, Map<number, Room[]>>();
        rooms.forEach((r) => {
            if (!map.has(r.property)) map.set(r.property, new Map());
            const floors = map.get(r.property)!;
            const f = r.floor ?? 0;
            if (!floors.has(f)) floors.set(f, []);
            floors.get(f)!.push(r);
        });

        return map;
    }, [rooms]);

    const counts = rooms.reduce<Record<string, number>>((acc, r) => ({ ...acc, [r.status.value]: (acc[r.status.value] ?? 0) + 1 }), {});

    return (
        <>
            <Head title="Kamar" />
            <PageHeader
                title="Kamar"
                description={`${rooms.length} kamar · ${counts.terisi ?? 0} terisi · ${counts.tersedia ?? 0} tersedia · ${counts.dipesan ?? 0} dipesan · ${counts.maintenance ?? 0} maintenance`}
                actions={
                    <Button onClick={() => setBulkOpen(true)}>
                        <Plus /> Tambah kamar
                    </Button>
                }
            />
            <div className="mb-4 flex flex-wrap items-center gap-2">
                <PropertyFilter properties={properties} value={filters.properti} />
                <NativeSelect value={filters.status ?? ''} onChange={(e) => applyQuery({ status: e.target.value })} className="h-10 w-auto bg-surface" aria-label="Filter status">
                    {STATUS_FILTERS.map(([v, l]) => (
                        <option key={v} value={v}>
                            {l}
                        </option>
                    ))}
                </NativeSelect>
                <NativeSelect value={filters.tipe ?? ''} onChange={(e) => applyQuery({ tipe: e.target.value })} className="h-10 w-auto bg-surface" aria-label="Filter tipe">
                    <option value="">Semua tipe</option>
                    {roomTypes
                        .filter((t) => !filters.properti || t.property_id === filters.properti)
                        .map((t) => (
                            <option key={t.id} value={t.id}>
                                {t.name} · {t.property}
                            </option>
                        ))}
                </NativeSelect>
                <div className="flex rounded-xl bg-surface p-1 sm:ml-auto">
                    <button
                        onClick={() => setView('grid')}
                        className={cn('flex h-8 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold', view === 'grid' ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                        aria-pressed={view === 'grid'}
                    >
                        <LayoutGrid className="size-4" /> Denah
                    </button>
                    <button
                        onClick={() => setView('table')}
                        className={cn('flex h-8 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold', view === 'table' ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                        aria-pressed={view === 'table'}
                    >
                        <List className="size-4" /> Tabel
                    </button>
                </div>
            </div>

            {rooms.length === 0 ? (
                <EmptyState className="bg-surface">Belum ada kamar yang cocok dengan filter ini.</EmptyState>
            ) : view === 'grid' ? (
                <div className="grid gap-4">
                    {[...grouped.entries()].map(([property, floors]) => (
                        <section key={property} className="rounded-2xl bg-surface p-5 md:p-6">
                            <h2 className="text-lg font-semibold">{property}</h2>
                            {[...floors.entries()]
                                .sort(([a], [b]) => a - b)
                                .map(([floor, list]) => (
                                    <div key={floor} className="mt-4">
                                        <p className="mb-2 text-[13px] font-medium text-ink-2">{floor ? `Lantai ${floor}` : 'Tanpa lantai'}</p>
                                        <div className="grid grid-cols-[repeat(auto-fill,minmax(112px,1fr))] gap-2">
                                            {list.map((room) => (
                                                <button
                                                    key={room.id}
                                                    onClick={() => setSelected(room)}
                                                    className={cn(
                                                        'flex min-h-[84px] flex-col items-start justify-between rounded-xl border p-3 text-left transition-transform hover:-translate-y-0.5',
                                                        TILE[room.status.value],
                                                    )}
                                                >
                                                    <span className="font-display text-lg leading-none font-semibold">{room.number}</span>
                                                    <span className="w-full truncate text-[12px] font-medium">{room.tenant ?? room.status.label}</span>
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                        </section>
                    ))}
                    <p className="flex flex-wrap gap-4 text-[13px] text-ink-2">
                        {(['tersedia', 'dipesan', 'terisi', 'maintenance'] as const).map((s) => (
                            <span key={s} className="flex items-center gap-1.5">
                                <span className={cn('size-3 rounded border', TILE[s])} /> {s.charAt(0).toUpperCase() + s.slice(1)}
                            </span>
                        ))}
                    </p>
                </div>
            ) : (
                <div className="overflow-x-auto rounded-2xl bg-surface">
                    <table className="w-full min-w-[720px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                        <thead>
                            <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                <th className="px-5 py-3 font-medium">Kamar</th>
                                <th className="py-3 font-medium">Tipe</th>
                                <th className="py-3 font-medium">Properti</th>
                                <th className="py-3 font-medium">Penghuni</th>
                                <th className="py-3 text-right font-medium">Tarif</th>
                                <th className="px-5 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rooms.map((room) => (
                                <tr key={room.id} className="cursor-pointer border-b border-line last:border-0 hover:bg-surface-muted/60" onClick={() => setSelected(room)}>
                                    <td className="px-5 py-3 font-semibold">
                                        {room.number}
                                        {room.floor ? <span className="font-normal text-ink-2"> · Lt {room.floor}</span> : null}
                                    </td>
                                    <td className="py-3">{room.type}</td>
                                    <td className="py-3">{room.property}</td>
                                    <td className="py-3">{room.tenant ?? <span className="text-ink-3">–</span>}</td>
                                    <td className="py-3 text-right tabular">{rupiah(room.price)}</td>
                                    <td className="px-5 py-3">
                                        <StatusBadge status={room.status} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <RoomPanel room={selected} onClose={() => setSelected(null)} />
            <BulkDialog open={bulkOpen} onOpenChange={setBulkOpen} roomTypes={roomTypes} defaultProperty={filters.properti} />
        </>
    );
}

function RoomPanel({ room, onClose }: { room: Room | null; onClose: () => void }) {
    const setStatus = (status: string) => {
        if (room) {
            router.patch(`/pemilik/kamar/${room.id}/status`, { status }, { preserveScroll: true, onSuccess: onClose });
        }
    };

    return (
        <Sheet open={!!room} onOpenChange={(o) => !o && onClose()}>
            <SheetContent side="right" className="gap-0 border-0 bg-surface p-0 sm:max-w-md">
                {room && (
                    <>
                        <div className="border-b border-line px-6 py-5">
                            <p className="text-sm text-ink-2">{room.property}</p>
                            <div className="mt-1 flex items-center gap-3">
                                <SheetTitle className="font-display text-2xl font-semibold">Kamar {room.number}</SheetTitle>
                                <StatusBadge status={room.status} />
                            </div>
                        </div>
                        <div className="grid gap-5 overflow-y-auto px-6 py-6 text-[15px]">
                            <dl className="grid grid-cols-2 gap-4">
                                <div>
                                    <dt className="text-[13px] text-ink-2">Tipe</dt>
                                    <dd className="font-semibold">{room.type}</dd>
                                </div>
                                <div>
                                    <dt className="text-[13px] text-ink-2">Lantai</dt>
                                    <dd className="font-semibold">{room.floor ?? '–'}</dd>
                                </div>
                                <div>
                                    <dt className="text-[13px] text-ink-2">Tarif</dt>
                                    <dd className="font-semibold tabular">{rupiah(room.price)}/bulan</dd>
                                </div>
                                <div>
                                    <dt className="text-[13px] text-ink-2">Penghuni saat ini</dt>
                                    <dd className="font-semibold">{room.tenant ?? '–'}</dd>
                                </div>
                            </dl>
                            {room.last_invoice && (
                                <div className="rounded-xl bg-ice p-4">
                                    <p className="text-[13px] text-ink-2">Tagihan terakhir</p>
                                    <div className="mt-1 flex items-center justify-between">
                                        <span className="font-semibold">
                                            {room.last_invoice.period} · {rupiah(room.last_invoice.total)}
                                        </span>
                                        <StatusBadge status={room.last_invoice.status} />
                                    </div>
                                </div>
                            )}
                            <div className="grid gap-2">
                                {room.tenancy_id && (
                                    <Button asChild variant="outline">
                                        <Link href={`/pemilik/penghuni/${room.tenancy_id}`}>Lihat penghuni</Link>
                                    </Button>
                                )}
                                {room.status.value === 'tersedia' && (
                                    <Button variant="outline" onClick={() => setStatus('maintenance')}>
                                        Jadikan Maintenance
                                    </Button>
                                )}
                                {room.status.value === 'maintenance' && <Button onClick={() => setStatus('tersedia')}>Jadikan Tersedia</Button>}
                                {(room.status.value === 'terisi' || room.status.value === 'dipesan') && (
                                    <p className="text-[13px] text-ink-2">
                                        Status Dipesan dan Terisi diatur otomatis oleh sistem. Perbaikan saat ada penghuni dicatat lewat keluhan.
                                    </p>
                                )}
                            </div>
                        </div>
                    </>
                )}
            </SheetContent>
        </Sheet>
    );
}

function BulkDialog({
    open,
    onOpenChange,
    roomTypes,
    defaultProperty,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    roomTypes: Props['roomTypes'];
    defaultProperty: string | null;
}) {
    const first = roomTypes.find((t) => !defaultProperty || t.property_id === defaultProperty);
    const form = useForm({ room_type_id: first?.id ?? '', prefix: '', start: 101, count: 10, floor: 1 });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Tambah kamar</DialogTitle>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/pemilik/kamar', { preserveScroll: true, onSuccess: () => onOpenChange(false) });
                    }}
                >
                    <Field label="Tipe kamar" error={form.errors.room_type_id}>
                        <NativeSelect value={form.data.room_type_id} onChange={(e) => form.setData('room_type_id', e.target.value)}>
                            {roomTypes.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.name} · {t.property}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <div className="grid grid-cols-4 gap-3">
                        <Field label="Awalan" hint="Opsional">
                            <Input value={form.data.prefix} onChange={(e) => form.setData('prefix', e.target.value)} placeholder="A-" />
                        </Field>
                        <Field label="Nomor awal" error={form.errors.start}>
                            <Input inputMode="numeric" value={form.data.start} onChange={(e) => form.setData('start', Number(e.target.value) || 0)} />
                        </Field>
                        <Field label="Jumlah" error={form.errors.count}>
                            <Input inputMode="numeric" value={form.data.count} onChange={(e) => form.setData('count', Number(e.target.value) || 0)} />
                        </Field>
                        <Field label="Lantai">
                            <Input inputMode="numeric" value={form.data.floor} onChange={(e) => form.setData('floor', Number(e.target.value) || 0)} />
                        </Field>
                    </div>
                    <p className="text-[13px] text-ink-2">
                        Akan dibuat kamar {form.data.prefix}
                        {form.data.start} sampai {form.data.prefix}
                        {form.data.start + Math.max(0, form.data.count - 1)}.
                    </p>
                    <div className="flex justify-end gap-2">
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Batal
                        </Button>
                        <Button type="submit" loading={form.processing}>
                            Tambah {form.data.count} kamar
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
