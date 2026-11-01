import { type ReactNode, useRef } from 'react';
import { SmoothScroll } from '@/components/motion/smooth-scroll';
import { useScrollReveal } from '@/components/motion/use-scroll-reveal';
import { Footer } from '@/components/public/footer';
import { Navbar } from '@/components/public/navbar';

export default function PublicLayout({ children, footer = true, transparentTop = false }: { children: ReactNode; footer?: boolean; transparentTop?: boolean }) {
    const rootRef = useRef<HTMLDivElement>(null);
    useScrollReveal(rootRef);

    // overflow-x-clip: elemen yang dianimasikan masuk dari samping tidak boleh melebarkan halaman di HP.
    return (
        <div ref={rootRef} className="min-h-screen overflow-x-clip bg-smoke">
            <SmoothScroll />
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[1100] focus:rounded-lg focus:bg-charcoal focus:px-4 focus:py-2 focus:text-smoke"
            >
                Lewati ke konten
            </a>
            <Navbar transparentTop={transparentTop} />
            <main id="konten">{children}</main>
            {footer && <Footer />}
        </div>
    );
}
