import type { RefObject } from 'react';
import { MOTION_OK, useMotion } from '@/lib/motion';

const FROM: Record<string, Record<string, number>> = {
    up: { y: 48 },
    left: { x: -64 },
    right: { x: 64 },
    scale: { scale: 0.92, y: 24 },
};

/**
 * Animasi muncul saat elemen masuk layar, dipasang lewat atribut:
 * - `data-reveal="up|left|right|scale"` pada elemen;
 * - tambah `data-reveal-stagger` agar anak-anaknya muncul bergantian;
 * - `data-countup` pada teks angka agar menghitung naik dari 0.
 */
export function useScrollReveal(scope: RefObject<HTMLElement | null>) {
    useMotion(
        ({ gsap, ScrollTrigger }) => {
            const mm = gsap.matchMedia();

            mm.add(MOTION_OK, () => {
                gsap.utils.toArray<HTMLElement>('[data-reveal]').forEach((el) => {
                    // Sudah terlihat dari HTML hasil SSR: jangan disembunyikan lalu dimunculkan lagi.
                    if (el.getBoundingClientRect().top < window.innerHeight) {
                        return;
                    }

                    const stagger = el.hasAttribute('data-reveal-stagger');

                    gsap.from(stagger ? el.children : el, {
                        ...FROM[el.dataset.reveal || 'up'],
                        autoAlpha: 0,
                        duration: 1,
                        stagger: stagger ? 0.12 : 0,
                        // Lepas gaya inline setelah selesai agar efek hover CSS tidak tertimpa.
                        clearProps: 'transform,opacity,visibility',
                        scrollTrigger: { trigger: el, start: 'top 88%', once: true },
                    });
                });

                gsap.utils.toArray<HTMLElement>('[data-countup]').forEach((el) => {
                    const end = Number(el.textContent?.replace(/\D/g, '') || 0);
                    const counter = { value: 0 };

                    gsap.to(counter, {
                        value: end,
                        duration: 1.4,
                        ease: 'power2.out',
                        scrollTrigger: { trigger: el, start: 'top 90%', once: true },
                        onUpdate: () => {
                            el.textContent = Math.round(counter.value).toLocaleString('id-ID');
                        },
                    });
                });
            });

            // Gambar lazy mengubah tinggi halaman; hitung ulang posisi pemicu setelah termuat.
            const refresh = () => ScrollTrigger.refresh();
            window.addEventListener('load', refresh);

            return () => window.removeEventListener('load', refresh);
        },
        { scope },
    );
}
