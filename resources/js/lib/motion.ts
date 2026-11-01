import type Lenis from 'lenis';
import { type DependencyList, type RefObject, useEffect } from 'react';

/** Animasi hanya untuk pengguna yang tidak memilih "kurangi gerakan" di perangkatnya. */
export const MOTION_OK = '(prefers-reduced-motion: no-preference)';

export type Motion = typeof import('./motion-core');

let loading: Promise<Motion> | null = null;

/** Unduh GSAP sekali saja, saat pertama kali dibutuhkan. */
export function loadMotion(): Promise<Motion> {
    loading ??= import('./motion-core');

    return loading;
}

/**
 * Pengganti `useGSAP` yang memuat GSAP secara asinkron. `setup` dijalankan di dalam `gsap.context` yang dibatasi
 * `scope`, lalu semua animasi & ScrollTrigger di-revert saat unmount atau saat `dependencies` berubah.
 * Konten sudah tampil dari HTML hasil SSR; animasi hanya menyusul setelah GSAP termuat.
 */
export function useMotion(
    setup: (motion: Motion) => void | (() => void),
    { scope, dependencies = [] }: { scope?: RefObject<HTMLElement | null>; dependencies?: DependencyList } = {},
) {
    useEffect(() => {
        let cancelled = false;
        let context: ReturnType<Motion['gsap']['context']> | undefined;

        void loadMotion().then((motion) => {
            if (!cancelled) {
                context = motion.gsap.context(() => setup(motion), scope?.current ?? undefined);
            }
        });

        return () => {
            cancelled = true;
            context?.revert();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps -- sama dengan `dependencies` di useGSAP
    }, dependencies);
}

/** Instance Lenis aktif (null di dashboard / saat reduced motion). */
let lenis: Lenis | null = null;

export function setLenis(instance: Lenis | null) {
    lenis = instance;
}

/**
 * Gulir halus ke elemen; jatuh ke scrollIntoView biasa bila Lenis tidak aktif.
 * Jarak dari navbar diambil dari scroll-margin-top section (scroll-mt-*), yang dihormati Lenis.
 */
export function scrollToTarget(target: string | HTMLElement, offset = 0) {
    const el = typeof target === 'string' ? document.querySelector<HTMLElement>(target) : target;

    if (!el) return false;

    if (lenis) {
        lenis.scrollTo(el, { offset, duration: 1.2 });
    } else {
        el.scrollIntoView({ behavior: window.matchMedia(MOTION_OK).matches ? 'smooth' : 'auto' });
    }

    return true;
}
