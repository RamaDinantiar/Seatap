import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

/** Kartu statistik: judul kecil, angka besar (Lexend), keterangan; seluruh kartu dapat diklik (UI/UX Brief 4). */
export function StatCard({ label, value, detail, href }: { label: string; value: ReactNode; detail?: ReactNode; href: string }) {
    return (
        <Link href={href} className="group min-w-0 rounded-2xl bg-surface p-4 transition-shadow hover:shadow-float sm:p-5">
            <p className="text-sm font-medium text-ink-2">{label}</p>
            <p className="mt-3 font-display text-[24px] leading-[1.1] font-semibold tracking-[-0.02em] tabular sm:text-[28px] md:text-[32px]">{value}</p>
            {detail && <p className="mt-2 text-[13px] text-ink-2">{detail}</p>}
        </Link>
    );
}
