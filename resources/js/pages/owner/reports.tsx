import { Head } from '@inertiajs/react';
import { Download, TrendingDown, TrendingUp } from 'lucide-react';
import { MonthFilter, PropertyFilter } from '@/components/owner/filters';
import { type OccupancyDay, OccupancyChart } from '@/components/owner/occupancy-chart';
import { PageHeader, Panel } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { date, rupiah } from '@/lib/format';
import { cn, withQuery } from '@/lib/utils';
import type { PropertyOption, Tone } from '@/types';

type Row = { label: string; amount: number };

type Props = {
    filters: { properti: string | null; bulan: string };
    properties: PropertyOption[];
    monthLabel: string;
    summary: {
        income: number;
        expense: number;
        net: number;
        occupancy: number | null;
        prev_occupancy: number | null;
        occupied_rooms: number;
        total_rooms: number;
        occupancy_as_of: string | null;
        prev_income: number;
        prev_expense: number;
        prev_net: number;
    };
    occupancyDays: OccupancyDay[];
    incomeByProperty: Row[];
    incomeByChannel: Row[];
    expenseByCategory: Row[];
    invoiceStatus: {
        label: string;
        tone: Tone;
        count: number;
        amount: number;
    }[];
};

/** Selisih okupansi dalam poin persentase (bukan persen dari persen). */
function OccupancyDelta({ now, prev }: { now: number | null; prev: number | null }) {
    if (now === null || prev === null) {
        return <span className="text-[13px] text-ink-2">Belum ada data bulan lalu</span>;
    }

    const diff = now - prev;

    return (
        <span className={cn('flex items-center gap-1 text-[13px] font-semibold', diff >= 0 ? 'text-success' : 'text-danger')}>
            {diff >= 0 ? <TrendingUp className="size-4" /> : <TrendingDown className="size-4" />}
            {diff >= 0 ? '+' : ''}
            {diff} poin dari bulan lalu
        </span>
    );
}

function Delta({ now, prev, inverse = false }: { now: number; prev: number; inverse?: boolean }) {
    if (!prev) {
        return <span className="text-[13px] text-ink-2">Belum ada data bulan lalu</span>;
    }

    const pct = Math.round(((now - prev) / Math.abs(prev)) * 100);
    const good = inverse ? pct <= 0 : pct >= 0;

    return (
        <span className={cn('flex items-center gap-1 text-[13px] font-semibold', good ? 'text-success' : 'text-danger')}>
            {pct >= 0 ? <TrendingUp className="size-4" /> : <TrendingDown className="size-4" />}
            {pct >= 0 ? '+' : ''}
            {pct}% dari bulan lalu
        </span>
    );
}

function Bars({ rows, shades = ['#252525'] }: { rows: Row[]; shades?: string[] }) {
    const max = Math.max(1, ...rows.map((r) => r.amount));

    return (
        <ul className="space-y-3">
            {rows.map((r, i) => (
                <li key={r.label}>
                    <div className="flex justify-between text-sm">
                        <span>{r.label}</span>
                        <span className="font-semibold tabular">{rupiah(r.amount)}</span>
                    </div>
                    <div className="mt-1 h-2 rounded-full bg-ice">
                        <div
                            className="h-full rounded-full"
                            style={{
                                width: `${(r.amount / max) * 100}%`,
                                background: shades[i % shades.length],
                            }}
                        />
                    </div>
                </li>
            ))}
            {rows.length === 0 && <li className="text-sm text-ink-2">Belum ada data.</li>}
        </ul>
    );
}

/** Laporan bulanan (PRD OWN-REP-01, UI/UX Brief 6.9). */
export default function Reports({ filters, properties, monthLabel, summary, occupancyDays, incomeByProperty, incomeByChannel, expenseByCategory, invoiceStatus }: Props) {
    return (
        <>
            <Head title="Laporan" />
            <PageHeader
                title="Laporan"
                description={`Rekap ${monthLabel}. Pemasukan dihitung dari tanggal pembayaran berhasil.`}
                actions={
                    <>
                        <PropertyFilter properties={properties} value={filters.properti} />
                        <MonthFilter value={filters.bulan} />
                        <Button variant="outline" asChild>
                            <a href={withQuery('/pemilik/laporan/ekspor', filters)}>
                                <Download /> Ekspor Excel
                            </a>
                        </Button>
                    </>
                }
            />
            <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                {[
                    ['Pemasukan', rupiah(summary.income), <Delta key="i" now={summary.income} prev={summary.prev_income} />],
                    ['Pengeluaran', rupiah(summary.expense), <Delta key="e" now={summary.expense} prev={summary.prev_expense} inverse />],
                    ['Laba bersih', rupiah(summary.net), <Delta key="n" now={summary.net} prev={summary.prev_net} />],
                    [
                        'Rata-rata okupansi',
                        summary.occupancy === null ? '–' : `${summary.occupancy}%`,
                        <OccupancyDelta key="o" now={summary.occupancy} prev={summary.prev_occupancy} />,
                    ],
                ].map(([label, value, detail]) => (
                    <div key={label as string} className="min-w-0 rounded-2xl bg-surface p-4 sm:p-5">
                        <p className="text-sm text-ink-2">{label}</p>
                        <p className="mt-2 font-display text-[19px] font-semibold tabular sm:text-[24px] md:text-[28px]">{value}</p>
                        <div className="mt-1">{detail}</div>
                    </div>
                ))}
            </div>
            <div className="mt-4 grid gap-4 lg:grid-cols-3">
                <Panel title="Pemasukan per properti">
                    <Bars rows={incomeByProperty} />
                </Panel>
                <Panel title="Pemasukan per metode">
                    <Bars rows={incomeByChannel} shades={['#252525', '#9EA2A6']} />
                </Panel>
                <Panel title="Pengeluaran per kategori">
                    <Bars rows={expenseByCategory} shades={['#252525', '#4A4A4A', '#797979', '#9EA2A6', '#C4C7CA', '#E1E3E5']} />
                </Panel>
            </div>
            <Panel
                className="mt-4"
                title={`Okupansi harian ${monthLabel}`}
                action={
                    summary.occupancy_as_of && (
                        <span className="text-sm text-ink-2">
                            {summary.occupied_rooms} dari {summary.total_rooms} kamar terisi per {date(summary.occupancy_as_of)}
                        </span>
                    )
                }
            >
                {occupancyDays.length > 0 ? (
                    <OccupancyChart days={occupancyDays} average={summary.occupancy} />
                ) : (
                    <p className="text-sm text-ink-2">Belum ada data okupansi untuk bulan ini. Data dicatat otomatis setiap malam.</p>
                )}
                <p className="mt-3 text-[13px] text-ink-2">Okupansi = kamar terisi ÷ kamar yang bisa disewa (kamar maintenance tidak dihitung).</p>
            </Panel>
            <Panel className="mt-4" title={`Status tagihan jatuh tempo ${monthLabel}`}>
                <div className="-mx-5 overflow-x-auto md:-mx-6">
                    <table className="w-full min-w-[480px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                        <thead>
                            <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                <th className="px-5 pb-3 font-medium md:px-6">Status</th>
                                <th className="pb-3 text-right font-medium">Jumlah</th>
                                <th className="px-5 pb-3 text-right font-medium md:px-6">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            {invoiceStatus.map((s) => (
                                <tr key={s.label} className="border-b border-line last:border-0">
                                    <td className="px-5 py-3 md:px-6">
                                        <StatusBadge tone={s.tone} label={s.label} />
                                    </td>
                                    <td className="py-3 text-right tabular">{s.count}</td>
                                    <td className="px-5 py-3 text-right font-medium tabular md:px-6">{rupiah(s.amount)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Panel>
        </>
    );
}
