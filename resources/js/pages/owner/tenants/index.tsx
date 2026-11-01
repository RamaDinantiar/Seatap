import { Head, Link } from '@inertiajs/react';
import { Download, Plus, Search, Upload, Users } from 'lucide-react';
import { useState } from 'react';
import { applyQuery, PropertyFilter, Tabs } from '@/components/owner/filters';
import { EmptyState } from '@/components/shared/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { InvoiceStatus, StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { date, rupiah } from '@/lib/format';
import { withQuery } from '@/lib/utils';
import type { PropertyOption, Status, Tenancy } from '@/types';

type Row = Tenancy & {
    current_invoice: { status: Status; is_overdue: boolean } | null;
};

/** Daftar penghuni (PRD OWN-TEN-02, UI/UX Brief 6.5). */
export default function TenantsIndex({
    filters,
    properties,
    tenancies,
}: {
    filters: { properti: string | null; status: string; cari: string };
    properties: PropertyOption[];
    tenancies: Row[];
}) {
    const [q, setQ] = useState(filters.cari);

    return (
        <>
            <Head title="Penghuni" />
            <PageHeader
                title="Penghuni"
                description="Penghuni aktif, akan datang, dan riwayat penghunian di properti Anda."
                actions={
                    <>
                        <Button variant="outline" asChild>
                            <a href={withQuery('/pemilik/penghuni/ekspor', filters)}>
                                <Download /> Ekspor Excel
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href="/pemilik/penghuni/impor">
                                <Upload /> Impor
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href="/pemilik/penghuni/tambah">
                                <Plus /> Tambah penghuni
                            </Link>
                        </Button>
                    </>
                }
            />
            <div className="mb-4 flex flex-wrap items-center gap-2">
                <Tabs
                    tabs={[
                        { value: 'aktif', label: 'Aktif' },
                        { value: 'akan_datang', label: 'Akan datang' },
                        { value: 'berakhir', label: 'Berakhir' },
                        { value: 'semua', label: 'Semua' },
                    ]}
                    value={filters.status}
                    onChange={(v) => applyQuery({ status: v })}
                />
                <PropertyFilter properties={properties} value={filters.properti} />
                <form
                    className="relative"
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyQuery({ cari: q });
                    }}
                >
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-3" />
                    <input
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="Nama atau nomor kamar"
                        className="h-10 rounded-[10px] border border-line bg-surface pr-3 pl-9 text-sm outline-none focus:border-charcoal"
                        aria-label="Cari penghuni"
                    />
                </form>
            </div>

            {tenancies.length === 0 ? (
                <EmptyState icon={<Users />} className="bg-surface">
                    Belum ada penghuni yang cocok.
                </EmptyState>
            ) : (
                <>
                    {/* Tabel (desktop) */}
                    <div className="hidden overflow-x-auto rounded-2xl bg-surface md:block">
                        <table className="w-full min-w-[900px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                            <thead>
                                <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                    <th className="px-5 py-3 font-medium">Nama</th>
                                    <th className="py-3 font-medium">Kamar</th>
                                    <th className="py-3 font-medium">Mulai sewa</th>
                                    <th className="py-3 font-medium">Berakhir</th>
                                    <th className="py-3 text-right font-medium">Tarif</th>
                                    <th className="px-4 py-3 font-medium">Bayar periode ini</th>
                                    <th className="px-5 py-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {tenancies.map((t) => (
                                    <tr key={t.id} className="border-b border-line last:border-0 hover:bg-surface-muted/60">
                                        <td className="px-5 py-3">
                                            <Link href={`/pemilik/penghuni/${t.id}`} className="font-semibold hover:underline">
                                                {t.tenant?.name}
                                            </Link>
                                        </td>
                                        <td className="py-3">
                                            {t.room?.number} <span className="text-ink-2">· {t.property?.name}</span>
                                        </td>
                                        <td className="py-3">{date(t.start_date)}</td>
                                        <td className="py-3">{t.end_date ? date(t.end_date) : <span className="text-ink-2">Berjalan</span>}</td>
                                        <td className="py-3 text-right tabular">{rupiah(t.rent_amount)}</td>
                                        <td className="px-4 py-3">
                                            {t.current_invoice ? <InvoiceStatus status={t.current_invoice.status} overdue={t.current_invoice.is_overdue} /> : '–'}
                                        </td>
                                        <td className="px-5 py-3">
                                            <StatusBadge status={t.status} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {/* Kartu (HP) */}
                    <ul className="grid gap-3 md:hidden">
                        {tenancies.map((t) => (
                            <li key={t.id}>
                                <Link href={`/pemilik/penghuni/${t.id}`} className="block rounded-2xl bg-surface p-4">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="font-semibold">{t.tenant?.name}</p>
                                            <p className="text-sm text-ink-2">
                                                Kamar {t.room?.number} · {t.property?.name}
                                            </p>
                                        </div>
                                        <StatusBadge status={t.status} />
                                    </div>
                                    <div className="mt-3 flex items-center justify-between text-sm">
                                        <span className="tabular">{rupiah(t.rent_amount)}/bln</span>
                                        {t.current_invoice && <InvoiceStatus status={t.current_invoice.status} overdue={t.current_invoice.is_overdue} />}
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </>
    );
}
