import { Head, Link, router, useForm } from '@inertiajs/react';
import { Copy, Download, Plus, Receipt, Search, Send, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { MonthFilter, PropertyFilter, applyQuery } from '@/components/owner/filters';
import { EmptyState } from '@/components/shared/empty-state';
import { Field, MoneyInput } from '@/components/shared/field';
import { PageHeader } from '@/components/shared/page-header';
import { InvoiceStatus, StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { Input, NativeSelect, Textarea } from '@/components/ui/input';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { date, dateCompact, dateTime, methodLabel, rupiah } from '@/lib/format';
import { cn, withQuery } from '@/lib/utils';
import type { Invoice, Option, PropertyOption } from '@/types';

type Props = {
    filters: {
        properti: string | null;
        periode: string | null;
        status: string | null;
        terlambat: boolean;
        cari: string;
    };
    properties: PropertyOption[];
    statuses: Option[];
    summary: Record<'total' | 'paid' | 'unpaid' | 'overdue', { count: number; amount: number }>;
    invoices: {
        data: Invoice[];
        current_page: number;
        last_page: number;
        total: number;
    };
    tenancies: { id: string; label: string }[];
};

/** Tagihan pemilik (PRD OWN-INV-01..04, UI/UX Brief 6.6). */
export default function InvoicesIndex({ filters, properties, statuses, summary, invoices, tenancies }: Props) {
    const [selected, setSelected] = useState<Invoice | null>(null);
    const [creating, setCreating] = useState(false);
    const [q, setQ] = useState(filters.cari);

    return (
        <>
            <Head title="Tagihan" />
            <PageHeader
                title="Tagihan"
                description="Tagihan sewa terbit otomatis 7 hari sebelum periode dimulai."
                actions={
                    <>
                        <Button variant="outline" asChild>
                            <a href={withQuery('/pemilik/tagihan/ekspor', filters)}>
                                <Download /> Ekspor Excel
                            </a>
                        </Button>
                        <Button onClick={() => setCreating(true)}>
                            <Plus /> Buat tagihan
                        </Button>
                    </>
                }
            />

            <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                {(
                    [
                        ['total', 'Tagihan bulan ini', ''],
                        ['paid', 'Sudah lunas', 'text-success'],
                        ['unpaid', 'Belum lunas', ''],
                        ['overdue', 'Terlambat', 'text-danger'],
                    ] as const
                ).map(([key, label, tone]) => (
                    <button
                        key={key}
                        onClick={() => key === 'overdue' && applyQuery({ terlambat: !filters.terlambat })}
                        className={cn(
                            'min-w-0 rounded-2xl bg-surface p-4 text-left sm:p-5',
                            key === 'overdue' && 'hover:ring-1 hover:ring-danger/30',
                            key === 'overdue' && filters.terlambat && 'ring-2 ring-danger',
                        )}
                    >
                        <p className="text-sm text-ink-2">{label}</p>
                        <p className={cn('mt-2 font-display text-[19px] font-semibold tabular sm:text-[24px] md:text-[28px]', tone)}>{rupiah(summary[key].amount)}</p>
                        <p className="text-[13px] text-ink-2">{summary[key].count} tagihan</p>
                    </button>
                ))}
            </div>

            <div className="mt-5 mb-4 flex flex-wrap items-center gap-2">
                <PropertyFilter properties={properties} value={filters.properti} />
                <MonthFilter value={filters.periode} param="periode" emptyLabel="Semua periode" ahead={2} />
                <NativeSelect value={filters.status ?? ''} onChange={(e) => applyQuery({ status: e.target.value })} className="h-10 w-auto bg-surface" aria-label="Status">
                    <option value="">Semua status</option>
                    {statuses.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.label}
                        </option>
                    ))}
                </NativeSelect>
                <label className="flex h-10 items-center gap-2 rounded-[10px] border border-line bg-surface px-3 text-sm">
                    <input type="checkbox" className="accent-charcoal" checked={filters.terlambat} onChange={(e) => applyQuery({ terlambat: e.target.checked })} /> Hanya terlambat
                </label>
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
                        placeholder="Nama, kamar, nomor tagihan"
                        aria-label="Cari tagihan"
                        className="h-10 rounded-[10px] border border-line bg-surface pr-3 pl-9 text-sm outline-none focus:border-charcoal"
                    />
                </form>
            </div>

            {invoices.data.length === 0 ? (
                <EmptyState icon={<Receipt />} className="bg-surface">
                    Tidak ada tagihan yang cocok dengan filter ini.
                </EmptyState>
            ) : (
                <div className="overflow-x-auto rounded-2xl bg-surface">
                    <table className="w-full min-w-[920px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                        <thead>
                            <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                <th className="px-5 py-3 font-medium">Nomor</th>
                                <th className="py-3 font-medium">Penghuni</th>
                                <th className="py-3 font-medium">Kamar</th>
                                <th className="py-3 font-medium">Periode</th>
                                <th className="py-3 font-medium">Jatuh tempo</th>
                                <th className="py-3 text-right font-medium">Total</th>
                                <th className="px-5 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {invoices.data.map((inv) => (
                                <tr key={inv.id} onClick={() => setSelected(inv)} className="cursor-pointer border-b border-line last:border-0 hover:bg-surface-muted/60">
                                    <td className="px-5 py-3 font-mono text-[13px] whitespace-nowrap">{inv.number}</td>
                                    <td className="py-3 font-medium">{inv.tenant?.name}</td>
                                    <td className="py-3">
                                        {inv.room} <span className="text-ink-2">· {inv.property}</span>
                                    </td>
                                    <td className="py-3">{inv.type.value === 'tambahan' ? 'Tambahan' : inv.period}</td>
                                    <td className={cn('py-3 whitespace-nowrap tabular', inv.is_overdue && 'font-semibold text-danger')}>{dateCompact(inv.due_date)}</td>
                                    <td className="py-3 text-right font-medium whitespace-nowrap tabular">{rupiah(inv.total)}</td>
                                    <td className="px-5 py-3">
                                        <InvoiceStatus status={inv.status} overdue={inv.is_overdue} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {invoices.last_page > 1 && (
                        <div className="flex items-center justify-between border-t border-line px-5 py-3 text-sm">
                            <span className="text-ink-2">
                                Halaman {invoices.current_page} dari {invoices.last_page} · {invoices.total} tagihan
                            </span>
                            <div className="flex gap-2">
                                <Button size="sm" variant="outline" disabled={invoices.current_page <= 1} onClick={() => goToPage(invoices.current_page - 1)}>
                                    Sebelumnya
                                </Button>
                                <Button size="sm" variant="outline" disabled={invoices.current_page >= invoices.last_page} onClick={() => goToPage(invoices.current_page + 1)}>
                                    Berikutnya
                                </Button>
                            </div>
                        </div>
                    )}
                </div>
            )}

            <InvoicePanel invoice={selected} onClose={() => setSelected(null)} />
            <CreateDialog open={creating} onOpenChange={setCreating} tenancies={tenancies} />
        </>
    );
}

function goToPage(page: number) {
    const url = new URL(window.location.href);
    url.searchParams.set('page', String(page));
    router.get(url.pathname + url.search, {}, { preserveScroll: true });
}

function InvoicePanel({ invoice, onClose }: { invoice: Invoice | null; onClose: () => void }) {
    const [mode, setMode] = useState<'none' | 'paid' | 'cancel'>('none');
    const paid = useForm({ note: '' });
    const cancel = useForm({ reason: '' });

    const close = () => {
        setMode('none');
        paid.reset();
        cancel.reset();
        onClose();
    };

    return (
        <Sheet open={!!invoice} onOpenChange={(o) => !o && close()}>
            <SheetContent side="right" className="gap-0 border-0 bg-surface p-0 sm:max-w-md">
                {invoice && (
                    <>
                        <div className="border-b border-line px-6 py-5">
                            <p className="font-mono text-[13px] text-ink-2">{invoice.number}</p>
                            <SheetTitle className="mt-1 font-display text-xl font-semibold">
                                {invoice.tenant?.name} · Kamar {invoice.room}
                            </SheetTitle>
                            <div className="mt-2">
                                <InvoiceStatus status={invoice.status} overdue={invoice.is_overdue} />
                            </div>
                        </div>
                        <div className="grid gap-6 overflow-y-auto px-6 py-6">
                            <section>
                                <h3 className="text-sm font-semibold">Rincian</h3>
                                <dl className="mt-3 space-y-2 text-sm">
                                    {invoice.items.map((item, i) => (
                                        <div key={i} className="flex justify-between gap-4">
                                            <dt className="text-ink-2">{item.description}</dt>
                                            <dd className="shrink-0 tabular">{rupiah(item.amount)}</dd>
                                        </div>
                                    ))}
                                    <div className="flex justify-between border-t border-line pt-2 text-base font-semibold">
                                        <dt>Total</dt>
                                        <dd className="tabular">{rupiah(invoice.total)}</dd>
                                    </div>
                                </dl>
                                <p className="mt-3 text-[13px] text-ink-2">
                                    Terbit {date(invoice.issue_date)} · Jatuh tempo {date(invoice.due_date)}
                                </p>
                                {invoice.manual_note && <p className="mt-2 rounded-lg bg-ice px-3 py-2 text-[13px]">Catatan lunas manual: {invoice.manual_note}</p>}
                            </section>

                            <section>
                                <h3 className="text-sm font-semibold">Riwayat percobaan pembayaran</h3>
                                {invoice.payments.length ? (
                                    <ul className="mt-3 space-y-2 text-sm">
                                        {invoice.payments.map((p) => (
                                            <li key={p.id} className="flex items-center justify-between gap-3">
                                                <span>
                                                    {methodLabel(p.method)} <span className="text-ink-2">· {dateTime(p.paid_at ?? p.created_at)}</span>
                                                </span>
                                                <StatusBadge status={p.status} />
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p className="mt-2 text-sm text-ink-2">Belum ada percobaan pembayaran.</p>
                                )}
                            </section>

                            {invoice.is_payable && (
                                <section>
                                    <h3 className="text-sm font-semibold">Link bayar</h3>
                                    <div className="mt-2 flex gap-2">
                                        <Input readOnly value={invoice.pay_url} className="h-10 text-[13px]" />
                                        <Button
                                            size="icon"
                                            variant="outline"
                                            aria-label="Salin link bayar"
                                            onClick={() => navigator.clipboard.writeText(invoice.pay_url).then(() => toast.success('Link bayar disalin.'))}
                                        >
                                            <Copy />
                                        </Button>
                                    </div>
                                </section>
                            )}

                            {mode === 'paid' && (
                                <form
                                    className="grid gap-3 rounded-xl bg-ice p-4"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        paid.post(`/pemilik/tagihan/${invoice.id}/lunas-manual`, {
                                            preserveScroll: true,
                                            onSuccess: close,
                                        });
                                    }}
                                >
                                    <p className="text-sm">Tandai lunas tanpa pembayaran online? Gunakan ini untuk pembayaran tunai atau transfer langsung. Catatan wajib diisi.</p>
                                    <Field label="Catatan" error={paid.errors.note}>
                                        <Textarea
                                            className="min-h-20 bg-surface"
                                            value={paid.data.note}
                                            onChange={(e) => paid.setData('note', e.target.value)}
                                            placeholder="cth: Dibayar tunai ke penjaga kos"
                                        />
                                    </Field>
                                    <div className="flex justify-end gap-2">
                                        <Button type="button" variant="outline" onClick={() => setMode('none')}>
                                            Batal
                                        </Button>
                                        <Button type="submit" loading={paid.processing}>
                                            Tandai lunas
                                        </Button>
                                    </div>
                                </form>
                            )}
                            {mode === 'cancel' && (
                                <form
                                    className="grid gap-3 rounded-xl bg-danger-bg p-4"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        cancel.post(`/pemilik/tagihan/${invoice.id}/batal`, {
                                            preserveScroll: true,
                                            onSuccess: close,
                                        });
                                    }}
                                >
                                    <Field label="Alasan pembatalan" error={cancel.errors.reason}>
                                        <Textarea className="min-h-20 bg-surface" value={cancel.data.reason} onChange={(e) => cancel.setData('reason', e.target.value)} />
                                    </Field>
                                    <div className="flex justify-end gap-2">
                                        <Button type="button" variant="outline" onClick={() => setMode('none')}>
                                            Kembali
                                        </Button>
                                        <Button type="submit" variant="destructive" loading={cancel.processing}>
                                            Batalkan tagihan
                                        </Button>
                                    </div>
                                </form>
                            )}

                            {invoice.is_payable && mode === 'none' && (
                                <div className="grid gap-2">
                                    <Button variant="outline" onClick={() => router.post(`/pemilik/tagihan/${invoice.id}/kirim-ulang`, {}, { preserveScroll: true })}>
                                        <Send /> Kirim ulang link
                                    </Button>
                                    <Button onClick={() => setMode('paid')}>Tandai lunas manual</Button>
                                    {invoice.status.value !== 'pending' && (
                                        <Button variant="ghost" className="text-danger" onClick={() => setMode('cancel')}>
                                            Batalkan tagihan
                                        </Button>
                                    )}
                                    {invoice.status.value === 'pending' && (
                                        <p className="text-[13px] text-ink-2">Tagihan Pending tidak bisa dibatalkan sampai percobaan pembayaran berakhir.</p>
                                    )}
                                </div>
                            )}
                            {invoice.tenant && (
                                <Link href={`/pemilik/penghuni`} className="text-sm text-ink-2 underline-offset-4 hover:underline">
                                    Lihat penghuni
                                </Link>
                            )}
                        </div>
                    </>
                )}
            </SheetContent>
        </Sheet>
    );
}

function CreateDialog({ open, onOpenChange, tenancies }: { open: boolean; onOpenChange: (o: boolean) => void; tenancies: Props['tenancies'] }) {
    const week = new Date();
    week.setDate(week.getDate() + 7);
    const form = useForm<{
        tenancy_id: string;
        due_date: string;
        items: { description: string; amount: number | '' }[];
        notes: string;
    }>({
        tenancy_id: tenancies[0]?.id ?? '',
        due_date: week.toISOString().slice(0, 10),
        items: [{ description: '', amount: '' }],
        notes: '',
    });
    const errors = form.errors as Record<string, string>;
    const total = form.data.items.reduce((s, i) => s + (Number(i.amount) || 0), 0);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle className="font-display text-xl font-semibold">Buat tagihan tambahan</DialogTitle>
                <DialogDescription>Contoh: token listrik, perbaikan karena kelalaian. Link bayar dikirim ke penghuni setelah disimpan.</DialogDescription>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/pemilik/tagihan', {
                            preserveScroll: true,
                            onSuccess: () => {
                                form.reset();
                                onOpenChange(false);
                            },
                        });
                    }}
                >
                    <Field label="Penghuni" error={errors.tenancy_id}>
                        <NativeSelect value={form.data.tenancy_id} onChange={(e) => form.setData('tenancy_id', e.target.value)}>
                            {tenancies.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <div className="grid gap-2">
                        <p className="text-[13px] font-semibold">Item tagihan</p>
                        {form.data.items.map((item, i) => (
                            <div key={i} className="grid grid-cols-[1fr_160px_auto] gap-2">
                                <Input
                                    placeholder="Deskripsi"
                                    value={item.description}
                                    aria-invalid={!!errors[`items.${i}.description`]}
                                    onChange={(e) =>
                                        form.setData(
                                            'items',
                                            form.data.items.map((it, j) =>
                                                j === i
                                                    ? {
                                                          ...it,
                                                          description: e.target.value,
                                                      }
                                                    : it,
                                            ),
                                        )
                                    }
                                />
                                <MoneyInput
                                    value={item.amount}
                                    invalid={!!errors[`items.${i}.amount`]}
                                    onChange={(v) =>
                                        form.setData(
                                            'items',
                                            form.data.items.map((it, j) => (j === i ? { ...it, amount: v } : it)),
                                        )
                                    }
                                />
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    aria-label="Hapus item"
                                    disabled={form.data.items.length === 1}
                                    onClick={() =>
                                        form.setData(
                                            'items',
                                            form.data.items.filter((_, j) => j !== i),
                                        )
                                    }
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        ))}
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="justify-self-start"
                            onClick={() => form.setData('items', [...form.data.items, { description: '', amount: '' }])}
                        >
                            <Plus /> Tambah item
                        </Button>
                    </div>
                    <Field label="Jatuh tempo" error={errors.due_date}>
                        <Input type="date" value={form.data.due_date} onChange={(e) => form.setData('due_date', e.target.value)} />
                    </Field>
                    <div className="flex items-center justify-between border-t border-line pt-4">
                        <p className="text-sm">
                            Total <span className="ml-1 font-display text-xl font-semibold tabular">{rupiah(total)}</span>
                        </p>
                        <div className="flex gap-2">
                            <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                                Batal
                            </Button>
                            <Button type="submit" loading={form.processing}>
                                Buat tagihan
                            </Button>
                        </div>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
