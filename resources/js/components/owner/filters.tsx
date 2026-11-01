import { router } from '@inertiajs/react';
import { NativeSelect } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { PropertyOption } from '@/types';

/** Ubah query string halaman saat ini tanpa kehilangan filter lain. */
export function applyQuery(patch: Record<string, string | number | boolean | null | undefined>) {
    const url = new URL(window.location.href);

    Object.entries(patch).forEach(([key, value]) => {
        if (value === null || value === undefined || value === '' || value === false) {
            url.searchParams.delete(key);
        } else {
            url.searchParams.set(key, String(value === true ? 1 : value));
        }
    });
    url.searchParams.delete('page');

    router.get(url.pathname + url.search, {}, { preserveScroll: true, preserveState: true });
}

export function PropertyFilter({ properties, value, className }: { properties: PropertyOption[]; value: string | null; className?: string }) {
    return (
        <NativeSelect
            value={value ?? ''}
            onChange={(e) => applyQuery({ properti: e.target.value })}
            className={cn('h-10 w-auto min-w-[180px] bg-surface', className)}
            aria-label="Filter properti"
        >
            <option value="">Semua properti</option>
            {properties.map((p) => (
                <option key={p.id} value={p.id}>
                    {p.name}
                </option>
            ))}
        </NativeSelect>
    );
}

const MONTH_NAMES = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** Daftar bulan "YYYY-MM" dari `back` bulan lalu sampai `ahead` bulan ke depan, terbaru di atas. */
function monthOptions(back: number, ahead: number) {
    const now = new Date();

    return Array.from({ length: back + ahead + 1 }, (_, i) => {
        const d = new Date(now.getFullYear(), now.getMonth() + ahead - i, 1);

        return { value: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`, label: `${MONTH_NAMES[d.getMonth()]} ${d.getFullYear()}` };
    });
}

/**
 * Pemilih bulan bertema (pengganti `<input type="month">` yang tampil "---------- ----" / berbahasa Inggris).
 * `param`: nama query string; `emptyLabel`: tampilkan opsi "semua" bila diisi; `ahead`: bulan ke depan yang boleh dipilih.
 */
export function MonthFilter({
    value,
    className,
    param = 'bulan',
    emptyLabel,
    ahead = 0,
}: {
    value: string | null | undefined;
    className?: string;
    param?: string;
    emptyLabel?: string;
    ahead?: number;
}) {
    return (
        <NativeSelect
            value={value ?? ''}
            onChange={(e) => applyQuery({ [param]: e.target.value })}
            className={cn('h-10 w-auto min-w-[170px] bg-surface', className)}
            aria-label="Pilih bulan"
        >
            {emptyLabel && <option value="">{emptyLabel}</option>}
            {monthOptions(23, ahead).map((m) => (
                <option key={m.value} value={m.value}>
                    {m.label}
                </option>
            ))}
        </NativeSelect>
    );
}

export function Tabs({ tabs, value, onChange }: { tabs: { value: string; label: string; count?: number }[]; value: string; onChange: (value: string) => void }) {
    return (
        <div className="scrollbar-none inline-flex max-w-full overflow-x-auto rounded-xl bg-surface p-1" role="tablist">
            {tabs.map((t) => (
                <button
                    key={t.value}
                    role="tab"
                    aria-selected={value === t.value}
                    onClick={() => onChange(t.value)}
                    className={cn(
                        'flex h-9 shrink-0 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition-colors',
                        value === t.value ? 'bg-charcoal text-smoke' : 'text-ink-2 hover:text-ink',
                    )}
                >
                    {t.label}
                    {!!t.count && <span className={cn('rounded-full px-1.5 text-[11px] tabular', value === t.value ? 'bg-smoke/20' : 'bg-ice')}>{t.count}</span>}
                </button>
            ))}
        </div>
    );
}
