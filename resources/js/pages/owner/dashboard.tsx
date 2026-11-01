import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowRight, Check, ClipboardList, MessageSquareWarning, Plus, Receipt, Timer } from 'lucide-react';
import { applyQuery, PropertyFilter } from '@/components/owner/filters';
import { type ChartRow, IncomeChart } from '@/components/owner/income-chart';
import { StatCard } from '@/components/owner/stat-card';
import { EmptyState } from '@/components/shared/empty-state';
import { Panel } from '@/components/shared/page-header';
import { InvoiceStatus } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Invoice, PropertyOption } from '@/types';

type Props = {
    filters: { properti: string | null; bulan: number };
    properties: PropertyOption[];
    hasProperty: boolean;
    onboarding: { label: string; done: boolean; href: string }[] | null;
    stats: {
        rooms_total: number;
        rooms_occupied: number;
        rooms_available: number;
        rooms_reserved: number;
        rooms_maintenance: number;
        tenants_active: number;
        invoices_pending_count: number;
        invoices_pending_amount: number;
        invoices_overdue_count: number;
        complaints_active: number;
        complaints_waiting: number;
    };
    chart: ChartRow[];
    actions: { kind: string; text: string; cta: string; href: string; invoice_id?: string }[];
    recentInvoices: Invoice[];
};

const ACTION_ICON = { application: ClipboardList, invoice: Receipt, complaint: MessageSquareWarning, tenancy: Timer } as const;

function greeting() {
    const h = new Date().getHours();

    return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 19 ? 'Selamat sore' : 'Selamat malam';
}

/** Dashboard pemilik (PRD OWN-DASH-01, UI/UX Brief 6.1). */
export default function OwnerDashboard({ filters, properties, hasProperty, onboarding, stats, chart, actions, recentInvoices }: Props) {
    const { auth } = usePage().props;
    const q = filters.properti ? `?properti=${filters.properti}` : '';
    const current = chart[chart.length - 1];

    if (!hasProperty) {
        return (
            <>
                <Head title="Dashboard" />
                <h1 className="text-[32px] font-semibold">
                    {greeting()}, {auth.user?.first_name}
                </h1>
                {onboarding && <Onboarding steps={onboarding} />}
                <EmptyState
                    className="mt-6 bg-surface"
                    icon={<Plus />}
                    action={
                        <Button asChild>
                            <Link href="/pemilik/properti/tambah">Tambah properti</Link>
                        </Button>
                    }
                >
                    Mulai dengan menambahkan properti pertama Anda.
                </EmptyState>
            </>
        );
    }

    return (
        <>
            <Head title="Dashboard" />
            <div className="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p className="text-sm font-medium text-ink-2">Dashboard</p>
                    <h1 className="mt-1 text-[28px] leading-tight font-semibold md:text-[32px]">
                        {greeting()}, {auth.user?.first_name}
                    </h1>
                </div>
                <PropertyFilter properties={properties} value={filters.properti} />
            </div>

            {onboarding && <Onboarding steps={onboarding} />}

            <div className="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4">
                <StatCard
                    label="Kamar"
                    href={`/pemilik/kamar${q}`}
                    value={
                        <>
                            {stats.rooms_occupied}
                            <span className="text-lg text-ink-2"> dari {stats.rooms_total} terisi</span>
                        </>
                    }
                    detail={`${stats.rooms_available} tersedia · ${stats.rooms_maintenance} maintenance${stats.rooms_reserved ? ` · ${stats.rooms_reserved} dipesan` : ''}`}
                />
                <StatCard label="Penghuni aktif" href={`/pemilik/penghuni${q}`} value={stats.tenants_active} />
                <StatCard
                    label="Tagihan pending"
                    href={`/pemilik/tagihan${q}`}
                    value={
                        <>
                            {stats.invoices_pending_count}
                            <span className="text-lg text-ink-2"> tagihan</span>
                        </>
                    }
                    detail={
                        <>
                            {rupiah(stats.invoices_pending_amount)}
                            {stats.invoices_overdue_count > 0 && <span className="font-semibold text-danger"> · {stats.invoices_overdue_count} terlambat</span>}
                        </>
                    }
                />
                <StatCard label="Keluhan aktif" href={`/pemilik/keluhan${q}`} value={stats.complaints_active} detail={`${stats.complaints_waiting} menunggu`} />
            </div>

            <div className="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <Panel
                    title="Pemasukan vs pengeluaran"
                    action={
                        <div className="flex rounded-lg bg-ice p-0.5 text-sm">
                            {[6, 12].map((m) => (
                                <button
                                    key={m}
                                    onClick={() => applyQuery({ bulan: m === 6 ? null : m })}
                                    className={cn('rounded-md px-3 py-1.5 font-semibold', filters.bulan === m ? 'bg-surface shadow-sm' : 'text-ink-2')}
                                >
                                    {m} bulan
                                </button>
                            ))}
                        </div>
                    }
                >
                    <div className="mb-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        <span className="flex items-center gap-2">
                            <span className="size-3 rounded-sm bg-charcoal" /> Pemasukan
                        </span>
                        <span className="flex items-center gap-2">
                            <span className="size-3 rounded-sm bg-[#B9BDC1]" /> Pengeluaran
                        </span>
                    </div>
                    <IncomeChart rows={chart} />
                    {current && (
                        <dl className="mt-5 grid gap-3 border-t border-line pt-4 text-sm sm:grid-cols-3">
                            <div>
                                <dt className="text-ink-2">Pemasukan {current.full_label}</dt>
                                <dd className="mt-1 font-display text-lg font-semibold tabular">{rupiah(current.income)}</dd>
                            </div>
                            <div>
                                <dt className="text-ink-2">Pengeluaran</dt>
                                <dd className="mt-1 font-display text-lg font-semibold tabular">{rupiah(current.expense)}</dd>
                            </div>
                            <div>
                                <dt className="text-ink-2">Laba bersih</dt>
                                <dd className="mt-1 font-display text-lg font-semibold tabular">{rupiah(current.income - current.expense)}</dd>
                            </div>
                        </dl>
                    )}
                </Panel>

                <Panel title="Perlu tindakan">
                    {actions.length === 0 ? (
                        <EmptyState icon={<Check />} className="py-8">
                            Semua beres. Tidak ada yang perlu ditindaklanjuti hari ini.
                        </EmptyState>
                    ) : (
                        <ul className="divide-y divide-line">
                            {actions.map((a, i) => {
                                const Icon = ACTION_ICON[a.kind as keyof typeof ACTION_ICON] ?? ClipboardList;

                                return (
                                    <li key={i} className="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                        <Icon className={cn('size-5 shrink-0', a.kind === 'invoice' ? 'text-danger' : 'text-ink-2')} strokeWidth={1.75} />
                                        <p className="min-w-0 flex-1 text-sm">{a.text}</p>
                                        {a.invoice_id ? (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() => router.post(`/pemilik/tagihan/${a.invoice_id}/kirim-ulang`, {}, { preserveScroll: true })}
                                            >
                                                {a.cta}
                                            </Button>
                                        ) : (
                                            <Button asChild size="sm" variant="outline">
                                                <Link href={a.href}>{a.cta}</Link>
                                            </Button>
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </Panel>
            </div>

            <Panel
                className="mt-4"
                title="Tagihan terbaru"
                action={
                    <Link href="/pemilik/tagihan" className="flex items-center gap-1 text-sm font-semibold text-ink-2 hover:text-ink">
                        Lihat semua <ArrowRight className="size-4" />
                    </Link>
                }
            >
                <div className="-mx-5 overflow-x-auto md:-mx-6">
                    <table className="w-full min-w-[640px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                        <thead>
                            <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                <th className="px-5 pb-3 font-medium md:px-6">Penghuni</th>
                                <th className="pb-3 font-medium">Kamar</th>
                                <th className="pb-3 font-medium">Periode</th>
                                <th className="pb-3 text-right font-medium">Total</th>
                                <th className="px-5 pb-3 font-medium md:px-6">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {recentInvoices.map((inv) => (
                                <tr key={inv.id} className="border-b border-line last:border-0 hover:bg-surface-muted/60">
                                    <td className="px-5 py-3 font-medium md:px-6">{inv.tenant?.name}</td>
                                    <td className="py-3">
                                        {inv.room} <span className="text-ink-2">· {inv.property}</span>
                                    </td>
                                    <td className="py-3">{inv.period}</td>
                                    <td className="py-3 text-right font-medium tabular">{rupiah(inv.total)}</td>
                                    <td className="px-5 py-3 md:px-6">
                                        <InvoiceStatus status={inv.status} overdue={inv.is_overdue} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Panel>
        </>
    );
}

function Onboarding({ steps }: { steps: { label: string; done: boolean; href: string }[] }) {
    const done = steps.filter((s) => s.done).length;

    return (
        <section className="mb-4 rounded-2xl bg-surface p-5 md:p-6" aria-label="Langkah awal">
            <div className="flex items-center justify-between gap-3">
                <h2 className="text-lg font-semibold">Siapkan kos Anda</h2>
                <span className="text-sm font-semibold text-ink-2">
                    {done} dari {steps.length} langkah
                </span>
            </div>
            <div className="mt-3 h-1.5 overflow-hidden rounded-full bg-ice">
                <div className="h-full rounded-full bg-charcoal transition-[width]" style={{ width: `${(done / steps.length) * 100}%` }} />
            </div>
            <ol className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                {steps.map((s) => (
                    <li key={s.label}>
                        <Link
                            href={s.href}
                            className={cn(
                                'flex items-center gap-3 rounded-xl border px-3 py-2.5 text-sm',
                                s.done ? 'border-transparent bg-ice text-ink-2' : 'border-line hover:border-line-strong',
                            )}
                        >
                            <span className={cn('grid size-5 place-items-center rounded-full', s.done ? 'bg-success text-white' : 'border border-line-strong')}>
                                {s.done && <Check className="size-3" strokeWidth={3} />}
                            </span>
                            <span className={cn(s.done && 'line-through')}>{s.label}</span>
                        </Link>
                    </li>
                ))}
            </ol>
        </section>
    );
}
