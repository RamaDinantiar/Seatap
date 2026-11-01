import { Head, Link } from '@inertiajs/react';
import { Receipt } from 'lucide-react';
import { EmptyState } from '@/components/shared/empty-state';
import { InvoiceCard } from '@/components/tenant/invoice-card';
import { cn } from '@/lib/utils';
import type { Invoice } from '@/types';

const TABS = [
    ['perlu', 'Perlu dibayar'],
    ['lunas', 'Lunas'],
    ['semua', 'Semua'],
];

export default function TenantInvoices({ tab, invoices }: { tab: string; invoices: Invoice[] }) {
    return (
        <>
            <Head title="Tagihan" />
            <div className="flex items-end justify-between gap-3">
                <h1 className="text-[28px] font-semibold">Tagihan</h1>
                <Link href="/akun/riwayat" className="text-sm font-semibold text-ink-2 hover:text-ink">
                    Riwayat transaksi
                </Link>
            </div>
            <div className="mt-5 inline-flex rounded-full bg-surface p-1" role="tablist">
                {TABS.map(([value, label]) => (
                    <Link
                        key={value}
                        href={`/akun/tagihan?tab=${value}`}
                        role="tab"
                        aria-selected={tab === value}
                        className={cn('rounded-full px-4 py-2 text-sm font-semibold', tab === value ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                    >
                        {label}
                    </Link>
                ))}
            </div>
            <div className="mt-5 grid gap-3 md:grid-cols-2">
                {invoices.map((invoice) => (
                    <InvoiceCard key={invoice.id} invoice={invoice} />
                ))}
            </div>
            {invoices.length === 0 && (
                <EmptyState icon={<Receipt />} className="mt-4 bg-surface">
                    {tab === 'perlu' ? 'Tidak ada tagihan yang perlu dibayar. Tagihan berikutnya akan dikirim ke WhatsApp Anda.' : 'Belum ada tagihan.'}
                </EmptyState>
            )}
        </>
    );
}
