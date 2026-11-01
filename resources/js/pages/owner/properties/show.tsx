import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChevronLeft, ExternalLink, ImagePlus, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Field, MoneyInput } from '@/components/shared/field';
import { Panel } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { cycleLabel, date, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Status } from '@/types';
import { responsive } from '@/lib/image';

type RoomType = {
    id: string;
    name: string;
    size_m2: number | null;
    monthly_price: number;
    yearly_price: number | null;
    facilities: string[];
    counts: Record<string, number>;
    total: number;
};

type Props = {
    property: {
        id: string;
        name: string;
        slug: string;
        status: Status;
        gender: Status;
        address: string;
        description: string | null;
        rules: string | null;
        deposit: number;
        billing_cycles: number[];
        grace_days: number;
        reminders_enabled: boolean;
        photos: { id: string; url: string; caption: string | null }[];
        rejection_reason: string | null;
        submitted_at: string | null;
        facilities: string[];
        room_types: RoomType[];
    };
    roomFacilities: { id: number; name: string }[];
    missing: string[];
    maxPhotos: number;
};

export default function PropertyShow({ property, roomFacilities, missing, maxPhotos }: Props) {
    const [typeOpen, setTypeOpen] = useState(false);

    return (
        <>
            <Head title={property.name} />
            <Link href="/pemilik/properti" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
                <ChevronLeft className="size-4" /> Properti
            </Link>
            <div className="mt-3 mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <h1 className="text-[28px] font-semibold md:text-[32px]">{property.name}</h1>
                        <StatusBadge status={property.status} />
                    </div>
                    <p className="mt-1 text-[15px] text-ink-2">
                        Kos {property.gender.label} · {property.address}
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    {property.status.value === 'aktif' && (
                        <Button asChild variant="outline">
                            <a href={`/kos/${property.slug}`} target="_blank" rel="noopener noreferrer">
                                <ExternalLink /> Lihat halaman publik
                            </a>
                        </Button>
                    )}
                    <Button asChild>
                        <Link href={`/pemilik/kamar?properti=${property.id}`}>Kelola kamar</Link>
                    </Button>
                </div>
            </div>

            <VerificationBanner property={property} missing={missing} />
            <PhotoManager propertyId={property.id} photos={property.photos} max={maxPhotos} />

            <div className="grid gap-4 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
                <Panel
                    title="Tipe kamar"
                    action={
                        <Button size="sm" variant="outline" onClick={() => setTypeOpen(true)}>
                            <Plus /> Tambah tipe
                        </Button>
                    }
                >
                    <div className="-mx-5 overflow-x-auto md:-mx-6">
                        <table className="w-full min-w-[560px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                            <thead>
                                <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                    <th className="px-5 pb-3 font-medium md:px-6">Nama</th>
                                    <th className="px-3 pb-3 font-medium whitespace-nowrap">Ukuran</th>
                                    <th className="px-3 pb-3 text-right font-medium">Bulanan</th>
                                    <th className="px-3 pb-3 text-right font-medium">Tahunan</th>
                                    <th className="pr-5 pb-3 pl-3 font-medium md:pr-6">Kamar</th>
                                </tr>
                            </thead>
                            <tbody>
                                {property.room_types.map((t) => (
                                    <tr key={t.id} className="border-b border-line last:border-0">
                                        <td className="min-w-[200px] px-5 py-3 md:px-6">
                                            <p className="font-semibold">{t.name}</p>
                                            <p className="text-[13px] text-ink-2">{t.facilities.join(', ')}</p>
                                        </td>
                                        <td className="px-3 py-3 whitespace-nowrap">{t.size_m2 ? `${t.size_m2} m²` : '–'}</td>
                                        <td className="px-3 py-3 text-right whitespace-nowrap tabular">{rupiah(t.monthly_price)}</td>
                                        <td className="px-3 py-3 text-right whitespace-nowrap tabular">{t.yearly_price ? rupiah(t.yearly_price) : '–'}</td>
                                        <td className="py-3 pr-5 pl-3 text-[13px] whitespace-nowrap md:pr-6">
                                            {t.total} kamar
                                            <span className="block text-ink-2">
                                                {t.counts.terisi ?? 0} terisi · {t.counts.tersedia ?? 0} tersedia
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Panel>

                <Panel title="Pengaturan sewa">
                    <dl className="space-y-3 text-[15px]">
                        {[
                            ['Deposit standar', rupiah(property.deposit)],
                            ['Durasi pembayaran', property.billing_cycles.map(cycleLabel).join(', ')],
                            ['Masa tenggang', `${property.grace_days} hari`],
                        ].map(([k, v]) => (
                            <div key={k} className="flex items-start justify-between gap-4">
                                <dt className="shrink-0 text-ink-2">{k}</dt>
                                <dd className="min-w-0 text-right font-medium">{v}</dd>
                            </div>
                        ))}
                        <div className="flex items-start justify-between gap-4">
                            <dt className="shrink-0 text-ink-2">Pengingat WhatsApp</dt>
                            <dd className="min-w-0 text-right">
                                <button
                                    type="button"
                                    role="switch"
                                    aria-checked={property.reminders_enabled}
                                    aria-label="Pengingat tagihan otomatis"
                                    onClick={() => router.patch(`/pemilik/properti/${property.id}/pengingat`, { enabled: !property.reminders_enabled }, { preserveScroll: true })}
                                    className={cn(
                                        'relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors',
                                        property.reminders_enabled ? 'bg-charcoal' : 'bg-line-strong/40',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow-sm transition-[translate]',
                                            property.reminders_enabled && 'translate-x-5',
                                        )}
                                    />
                                </button>
                                <p className="mt-1 text-[13px] text-ink-2">{property.reminders_enabled ? 'H-3, H-1, H0, H+1, H+3 pukul 09.00' : 'Nonaktif'}</p>
                            </dd>
                        </div>
                    </dl>
                    <h3 className="mt-6 text-sm font-semibold">Fasilitas umum</h3>
                    <p className="mt-1 text-sm text-ink-2">{property.facilities.join(', ') || '–'}</p>
                </Panel>
            </div>

            <RoomTypeSheet open={typeOpen} onOpenChange={setTypeOpen} propertyId={property.id} facilities={roomFacilities} />
        </>
    );
}

function RoomTypeSheet({
    open,
    onOpenChange,
    propertyId,
    facilities,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    propertyId: string;
    facilities: { id: number; name: string }[];
}) {
    const form = useForm<{ name: string; size_m2: string; monthly_price: number | ''; yearly_price: number | ''; facility_ids: number[] }>({
        name: '',
        size_m2: '',
        monthly_price: '',
        yearly_price: '',
        facility_ids: [],
    });

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent side="right" className="gap-0 border-0 bg-surface p-0 sm:max-w-md">
                <div className="border-b border-line px-6 py-5">
                    <SheetTitle className="font-display text-xl font-semibold">Tambah tipe kamar</SheetTitle>
                </div>
                <form
                    className="grid gap-5 overflow-y-auto px-6 py-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/pemilik/properti/${propertyId}/tipe-kamar`, {
                            preserveScroll: true,
                            onSuccess: () => {
                                form.reset();
                                onOpenChange(false);
                            },
                        });
                    }}
                >
                    <Field label="Nama tipe" error={form.errors.name}>
                        <Input placeholder="cth: Kamar AC + KM Dalam" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </Field>
                    <Field label="Ukuran (m²)" error={form.errors.size_m2}>
                        <Input inputMode="decimal" value={form.data.size_m2} onChange={(e) => form.setData('size_m2', e.target.value)} />
                    </Field>
                    <div className="grid grid-cols-2 gap-3">
                        <Field label="Harga bulanan" error={form.errors.monthly_price}>
                            <MoneyInput value={form.data.monthly_price} onChange={(v) => form.setData('monthly_price', v)} />
                        </Field>
                        <Field label="Harga tahunan" hint="Opsional">
                            <MoneyInput value={form.data.yearly_price} onChange={(v) => form.setData('yearly_price', v)} />
                        </Field>
                    </div>
                    <Field label="Fasilitas kamar">
                        <div className="flex flex-wrap gap-2">
                            {facilities.map((f) => {
                                const on = form.data.facility_ids.includes(f.id);

                                return (
                                    <button
                                        type="button"
                                        key={f.id}
                                        aria-pressed={on}
                                        onClick={() => form.setData('facility_ids', on ? form.data.facility_ids.filter((x) => x !== f.id) : [...form.data.facility_ids, f.id])}
                                        className={cn('h-9 rounded-full border px-3.5 text-sm', on ? 'border-charcoal bg-charcoal text-smoke' : 'border-line')}
                                    >
                                        {f.name}
                                    </button>
                                );
                            })}
                        </div>
                    </Field>
                    <Button type="submit" size="lg" loading={form.processing}>
                        Simpan tipe kamar
                    </Button>
                </form>
            </SheetContent>
        </Sheet>
    );
}

/** Status verifikasi properti dan tombol "Ajukan verifikasi" (PRD OWN-PROP-01 KP2–KP3). */
function VerificationBanner({ property, missing }: { property: Props['property']; missing: string[] }) {
    const [submitting, setSubmitting] = useState(false);
    const status = property.status.value;

    if (status === 'aktif') {
        return null;
    }

    if (status === 'menunggu_verifikasi') {
        return (
            <div className="mb-4 rounded-2xl bg-info-bg px-5 py-4 text-sm text-info">
                <p className="font-semibold">Sedang ditinjau tim Seatap</p>
                <p className="mt-0.5">
                    Diajukan {property.submitted_at ? date(property.submitted_at) : ''}. Properti tampil di pencarian setelah disetujui, biasanya 1–2 hari kerja.
                </p>
            </div>
        );
    }

    if (status === 'nonaktif') {
        return (
            <div className="mb-4 rounded-2xl bg-danger-bg px-5 py-4 text-sm text-danger">
                <p className="font-semibold">Properti ditangguhkan dan tidak tampil di pencarian</p>
                {property.rejection_reason && <p className="mt-0.5">Alasan: {property.rejection_reason}</p>}
                <p className="mt-0.5">Penghuni dan tagihan yang berjalan tidak terpengaruh. Hubungi Seatap untuk mengaktifkan kembali.</p>
            </div>
        );
    }

    // Draf atau Ditolak
    return (
        <div
            className={cn(
                'mb-4 flex flex-col gap-3 rounded-2xl px-5 py-4 text-sm md:flex-row md:items-center md:justify-between',
                status === 'ditolak' ? 'bg-danger-bg text-danger' : 'bg-warning-bg text-warning',
            )}
        >
            <div>
                <p className="font-semibold">{status === 'ditolak' ? 'Pengajuan ditolak. Perbaiki lalu ajukan lagi.' : 'Properti belum tampil di pencarian'}</p>
                {property.rejection_reason && <p className="mt-0.5">Alasan: {property.rejection_reason}</p>}
                {missing.length > 0 ? (
                    <ul className="mt-1 list-disc pl-5">
                        {missing.map((m) => (
                            <li key={m}>{m}</li>
                        ))}
                    </ul>
                ) : (
                    <p className="mt-0.5">Data sudah lengkap. Ajukan agar tim Seatap meninjau dan menayangkannya.</p>
                )}
            </div>
            <Button
                className="shrink-0"
                disabled={missing.length > 0}
                loading={submitting}
                onClick={() =>
                    router.post(`/pemilik/properti/${property.id}/ajukan`, {}, { preserveScroll: true, onStart: () => setSubmitting(true), onFinish: () => setSubmitting(false) })
                }
            >
                Ajukan verifikasi
            </Button>
        </div>
    );
}

/** Foto properti: unggah beberapa sekaligus (JPG/PNG/WebP, maks. 5 MB), hapus, jadikan sampul. Foto pertama = sampul. */
function PhotoManager({ propertyId, photos, max }: { propertyId: string; photos: Props['property']['photos']; max: number }) {
    const form = useForm<{ photos: File[] }>({ photos: [] });
    const errors = form.errors as Record<string, string>;
    const error = Object.entries(errors).find(([k]) => k.startsWith('photos'))?.[1];

    const upload = (files: FileList | null) => {
        if (!files?.length) return;

        form.transform(() => ({ photos: Array.from(files) }));
        form.post(`/pemilik/properti/${propertyId}/foto`, { forceFormData: true, preserveScroll: true });
    };

    return (
        <section className="mb-4 rounded-2xl bg-surface p-5 md:p-6">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-lg font-semibold">Foto</h2>
                    <p className="text-sm text-ink-2">
                        {photos.length}/{max} foto · minimal 3 · JPG, PNG, atau WebP maks. 5 MB. Lokasi GPS di foto otomatis dihapus.
                    </p>
                </div>
                <Button asChild variant="outline" loading={form.processing}>
                    <label className={cn('cursor-pointer', photos.length >= max && 'pointer-events-none opacity-50')}>
                        <ImagePlus /> {form.processing ? 'Mengunggah…' : 'Unggah foto'}
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            className="sr-only"
                            onChange={(e) => upload(e.target.files)}
                            disabled={photos.length >= max}
                        />
                    </label>
                </Button>
            </div>
            {error && (
                <p className="mb-3 text-sm text-danger" role="alert">
                    {error}
                </p>
            )}
            {photos.length > 0 ? (
                <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    {photos.map((p, i) => (
                        <li key={p.id} className="group relative aspect-[4/3] overflow-hidden rounded-xl bg-ice">
                            <img {...responsive(p.url, '224px')} alt={p.caption ?? ''} loading="lazy" className="size-full object-cover" />
                            {i === 0 && <span className="absolute top-2 left-2 rounded-full bg-charcoal/85 px-2 py-0.5 text-[11px] font-semibold text-smoke">Sampul</span>}
                            <div className="absolute inset-x-2 bottom-2 flex justify-end gap-1.5 opacity-100 transition-opacity md:opacity-0 md:group-focus-within:opacity-100 md:group-hover:opacity-100">
                                {i > 0 && (
                                    <Button
                                        size="sm"
                                        variant="light"
                                        onClick={() => router.patch(`/pemilik/properti/${propertyId}/foto/${p.id}/sampul`, {}, { preserveScroll: true })}
                                    >
                                        Jadikan sampul
                                    </Button>
                                )}
                                <Button
                                    size="icon-sm"
                                    variant="light"
                                    aria-label="Hapus foto"
                                    onClick={() => confirm('Hapus foto ini?') && router.delete(`/pemilik/properti/${propertyId}/foto/${p.id}`, { preserveScroll: true })}
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="rounded-xl bg-ice px-4 py-8 text-center text-sm text-ink-2">Belum ada foto. Unggah foto tampak depan, kamar, kamar mandi, dan area bersama.</p>
            )}
        </section>
    );
}
