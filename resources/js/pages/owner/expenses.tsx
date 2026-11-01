import { Head, router, useForm } from '@inertiajs/react';
import { Copy, Plus, Trash2, Wallet } from 'lucide-react';
import { useState } from 'react';
import { applyQuery, MonthFilter, PropertyFilter } from '@/components/owner/filters';
import { EmptyState } from '@/components/shared/empty-state';
import { Field, MoneyInput } from '@/components/shared/field';
import { PageHeader, Panel } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input, NativeSelect } from '@/components/ui/input';
import { dateCompact, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Option, PropertyOption } from '@/types';

type Props = {
    filters: { properti: string | null; bulan: string; kategori: string | null };
    properties: PropertyOption[];
    categories: Option[];
    total: number;
    byCategory: { value: string; label: string; amount: number }[];
    expenses: { id: string; date: string; category: string; description: string | null; property: string; amount: number; has_receipt: boolean }[];
};

const SHADES = ['#252525', '#4A4A4A', '#797979', '#9EA2A6', '#C4C7CA', '#E1E3E5'];

/** Pengeluaran (PRD OWN-EXP-01, UI/UX Brief 6.7). */
export default function Expenses({ filters, properties, categories, total, byCategory, expenses }: Props) {
    const [open, setOpen] = useState(false);
    const max = Math.max(1, ...byCategory.map((c) => c.amount));

    return (
        <>
            <Head title="Pengeluaran" />
            <PageHeader
                title="Pengeluaran"
                description="Catat biaya operasional agar laba bersih di laporan akurat."
                actions={
                    <>
                        <Button variant="outline" onClick={() => router.post('/pemilik/pengeluaran', { copy_last_month: 1, bulan: filters.bulan }, { preserveScroll: true })}>
                            <Copy /> Salin dari bulan lalu
                        </Button>
                        <Button onClick={() => setOpen(true)}>
                            <Plus /> Tambah pengeluaran
                        </Button>
                    </>
                }
            />
            <div className="mb-4 flex flex-wrap gap-2">
                <PropertyFilter properties={properties} value={filters.properti} />
                <MonthFilter value={filters.bulan} />
                <NativeSelect value={filters.kategori ?? ''} onChange={(e) => applyQuery({ kategori: e.target.value })} className="h-10 w-auto bg-surface" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    {categories.map((c) => (
                        <option key={c.value} value={c.value}>
                            {c.label}
                        </option>
                    ))}
                </NativeSelect>
            </div>

            <div className="grid gap-4 xl:grid-cols-[360px_minmax(0,1fr)]">
                <Panel title="Ringkasan">
                    <p className="text-sm text-ink-2">Total bulan ini</p>
                    <p className="font-display text-[32px] font-semibold tabular">{rupiah(total)}</p>
                    <ul className="mt-5 space-y-3">
                        {byCategory.map((c, i) => (
                            <li key={c.value}>
                                <div className="flex justify-between text-sm">
                                    <span>{c.label}</span>
                                    <span className="font-semibold tabular">{rupiah(c.amount)}</span>
                                </div>
                                <div className="mt-1 h-2 rounded-full bg-ice">
                                    <div className="h-full rounded-full" style={{ width: `${(c.amount / max) * 100}%`, background: SHADES[i % SHADES.length] }} />
                                </div>
                            </li>
                        ))}
                    </ul>
                </Panel>
                <div className="overflow-x-auto rounded-2xl bg-surface">
                    {expenses.length === 0 ? (
                        <EmptyState icon={<Wallet />}>Belum ada pengeluaran di bulan ini.</EmptyState>
                    ) : (
                        <table className="w-full min-w-[640px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                            <thead>
                                <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                    <th className="px-5 py-3 font-medium">Tanggal</th>
                                    <th className="px-3 py-3 font-medium">Kategori</th>
                                    <th className="px-3 py-3 font-medium">Keterangan</th>
                                    <th className="px-3 py-3 font-medium">Properti</th>
                                    <th className="px-3 py-3 text-right font-medium">Nominal</th>
                                    <th className="px-5 py-3" />
                                </tr>
                            </thead>
                            <tbody>
                                {expenses.map((e) => (
                                    <tr key={e.id} className="border-b border-line last:border-0">
                                        <td className="px-5 py-3 whitespace-nowrap tabular">{dateCompact(e.date)}</td>
                                        <td className="px-3 py-3">
                                            <span className="rounded-full bg-ice px-2.5 py-1 text-[12px] font-semibold whitespace-nowrap">{e.category}</span>
                                        </td>
                                        <td className="px-3 py-3">{e.description ?? '–'}</td>
                                        <td className="px-3 py-3 text-ink-2">{e.property}</td>
                                        <td className="px-3 py-3 text-right font-medium whitespace-nowrap tabular">{rupiah(e.amount)}</td>
                                        <td className="px-5 py-3 text-right">
                                            <Button
                                                size="icon-sm"
                                                variant="ghost"
                                                aria-label="Hapus"
                                                onClick={() => confirm('Hapus pengeluaran ini?') && router.delete(`/pemilik/pengeluaran/${e.id}`, { preserveScroll: true })}
                                            >
                                                <Trash2 />
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
            <ExpenseDialog open={open} onOpenChange={setOpen} properties={properties} categories={categories} defaultProperty={filters.properti} />
        </>
    );
}

function ExpenseDialog({
    open,
    onOpenChange,
    properties,
    categories,
    defaultProperty,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    properties: PropertyOption[];
    categories: Option[];
    defaultProperty: string | null;
}) {
    const form = useForm({
        property_id: defaultProperty ?? properties[0]?.id ?? '',
        category: 'listrik',
        amount: '' as number | '',
        spent_on: new Date().toISOString().slice(0, 10),
        description: '',
    });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Tambah pengeluaran</DialogTitle>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/pemilik/pengeluaran', {
                            preserveScroll: true,
                            onSuccess: () => {
                                form.reset('amount', 'description');
                                onOpenChange(false);
                            },
                        });
                    }}
                >
                    <Field label="Kategori" error={form.errors.category}>
                        <div className="flex flex-wrap gap-2">
                            {categories.map((c) => (
                                <button
                                    type="button"
                                    key={c.value}
                                    onClick={() => form.setData('category', c.value)}
                                    className={cn(
                                        'h-9 rounded-full border px-3.5 text-sm',
                                        form.data.category === c.value ? 'border-charcoal bg-charcoal text-smoke' : 'border-line',
                                    )}
                                >
                                    {c.label}
                                </button>
                            ))}
                        </div>
                    </Field>
                    <div className="grid grid-cols-2 gap-3">
                        <Field label="Nominal" error={form.errors.amount}>
                            <MoneyInput value={form.data.amount} onChange={(v) => form.setData('amount', v)} />
                        </Field>
                        <Field label="Tanggal" error={form.errors.spent_on}>
                            <Input type="date" value={form.data.spent_on} onChange={(e) => form.setData('spent_on', e.target.value)} />
                        </Field>
                    </div>
                    <Field label="Properti" error={form.errors.property_id}>
                        <NativeSelect value={form.data.property_id} onChange={(e) => form.setData('property_id', e.target.value)}>
                            {properties.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field label="Keterangan">
                        <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} placeholder="cth: Tagihan listrik PLN" />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Batal
                        </Button>
                        <Button type="submit" loading={form.processing}>
                            Simpan
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
