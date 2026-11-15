import { Head, Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import { Logo } from '@/components/brand/logo';
import { responsive } from '@/lib/image';

function BackLink({ className }: { className?: string }) {
    return (
        <Link
            href="/"
            className={`group/back inline-flex min-h-10 items-center gap-2.5 text-sm font-semibold text-charcoal transition-opacity hover:opacity-70 ${className ?? ''}`}
        >
            <ChevronLeft className="size-5 transition-[translate] duration-300 group-hover/back:-translate-x-0.5" strokeWidth={2} />
            Kembali
        </Link>
    );
}

/**
 * Layout Masuk/Daftar (Figma "DAFTAR / MASUK"): latar Smoke penuh, foto monokrom dalam kartu membulat
 * di kiri dengan tombol "Kembali", form langsung di latar pada kolom kanan.
 */
export default function AuthSplitLayout({ title, children, headline, subline }: { title: string; children: ReactNode; headline?: ReactNode; subline?: ReactNode }) {
    return (
        <div className="grid h-dvh overflow-hidden bg-smoke lg:grid-cols-[691fr_728fr] lg:p-[21px] lg:pr-0 short:lg:p-3 short:lg:pr-0">
            <Head title={title} />

            <aside className="relative hidden overflow-hidden rounded-3xl lg:block">
                <img {...responsive('/images/auth.jpg', '50vw')} alt="" className="absolute inset-0 size-full object-cover grayscale" />
                <div className="absolute inset-0 bg-gradient-to-b from-white/70 via-white/10 to-black/40" />
                <div className="relative flex h-full flex-col justify-between px-7 pt-10 pb-8 short:pt-6">
                    <div>
                        <BackLink />
                        <h2 className="mt-12 max-w-[602px] text-[40px] leading-[1.25] font-semibold tracking-[-0.03em] text-charcoal xl:text-[48px] short:mt-8 short:text-[36px]">
                            {headline ?? 'Temukan kenyamanan kos idaman tanpa kompromi.'}
                        </h2>
                        <p className="mt-6 max-w-[420px] text-xl leading-[1.54] font-medium text-charcoal xl:text-[22px] short:mt-4 short:text-lg">
                            {subline ?? 'Ketersediaan kamar langsung dari pemiliknya. Bayar sewa online, tanpa kirim bukti transfer.'}
                        </p>
                    </div>
                    <div className="flex items-end justify-between">
                        <Link href="/" aria-label="Kembali ke beranda Seatap">
                            <Logo light />
                        </Link>
                        <p className="text-lg text-smoke">© 2026 Seatap Indonesia.</p>
                    </div>
                </div>
            </aside>

            {/* Ukuran kontrol mengikuti Figma: input 48px bersudut 12px, garis #BCBCBC. */}
            <section className="relative flex min-h-0 flex-col justify-center-safe overflow-y-auto px-5 pt-16 pb-6 sm:px-12 lg:py-8 xl:px-[55px] short:lg:py-4 [&_input:not([type=checkbox])]:h-12 [&_input:not([type=checkbox])]:rounded-xl [&_input:not([type=checkbox])]:border-[#bcbcbc] short:[&_input:not([type=checkbox])]:h-10">
                <BackLink className="absolute top-5 left-5 lg:hidden" />
                <Link href="/" className="mb-6 shrink-0 self-center lg:hidden short:mb-4" aria-label="Kembali ke beranda Seatap">
                    <Logo />
                </Link>
                {children}
            </section>
        </div>
    );
}
