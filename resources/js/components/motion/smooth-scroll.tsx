import { useEffect } from 'react';
import { loadMotion, MOTION_OK, setLenis } from '@/lib/motion';

/**
 * Smooth scroll (Lenis) untuk halaman publik, disinkronkan dengan ScrollTrigger.
 * Lenis & GSAP diunduh setelah halaman tampil, bukan di muatan awal.
 * Elemen yang punya scroll sendiri (peta, daftar) diberi `data-lenis-prevent`.
 */
export function SmoothScroll() {
    useEffect(() => {
        if (!window.matchMedia(MOTION_OK).matches) return;

        let cleanup: (() => void) | undefined;
        let cancelled = false;

        void Promise.all([import('lenis'), loadMotion()]).then(([{ default: Lenis }, { gsap, ScrollTrigger }]) => {
            if (cancelled) return;

            const lenis = new Lenis({
                lerp: 0.1,
                // Dialog, Sheet, dan daftar dropdown (portal Radix) tetap memakai scroll bawaannya.
                prevent: (node) => node.getAttribute('role') === 'dialog' || node.getAttribute('role') === 'listbox' || node.hasAttribute('data-radix-popper-content-wrapper'),
            });
            setLenis(lenis);

            lenis.on('scroll', () => ScrollTrigger.update());
            const tick = (time: number) => lenis.raf(time * 1000);
            gsap.ticker.add(tick);
            gsap.ticker.lagSmoothing(0);

            // Dialog/Sheet/Select Radix mengunci scroll lewat atribut di <body>; hentikan Lenis selama itu.
            const syncLock = () => (document.body.hasAttribute('data-scroll-locked') ? lenis.stop() : lenis.start());
            const observer = new MutationObserver(syncLock);
            observer.observe(document.body, { attributes: true, attributeFilter: ['data-scroll-locked'] });

            cleanup = () => {
                observer.disconnect();
                gsap.ticker.remove(tick);
                gsap.ticker.lagSmoothing(500, 33);
                lenis.destroy();
                setLenis(null);
            };
        });

        return () => {
            cancelled = true;
            cleanup?.();
        };
    }, []);

    return null;
}
