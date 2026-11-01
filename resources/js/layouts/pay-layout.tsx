import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Logo } from '@/components/brand/logo';

/** Tanpa navigasi akun (UI/UX Brief 7.5). */
export default function PayLayout({ title, children }: { title: string; children: ReactNode }) {
    return (
        <div className="min-h-screen bg-bg-app px-4 py-8 md:py-14">
            <Head title={title}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>
            <div className="mx-auto max-w-[480px]">
                <Link href="/" className="mb-6 flex justify-center" aria-label="Seatap">
                    <Logo />
                </Link>
                {children}
            </div>
        </div>
    );
}
