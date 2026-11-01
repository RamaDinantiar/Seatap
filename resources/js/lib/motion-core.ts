import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

/**
 * GSAP + ScrollTrigger (±45 KB gzip). Sengaja terpisah dari `lib/motion.ts` dan dimuat lewat `loadMotion()`
 * setelah halaman tampil, agar tidak ikut muatan awal halaman publik (TRD 14: JS awal ≤ 200 KB gzip).
 */
gsap.registerPlugin(ScrollTrigger);

// Kurva gerak Seatap: cepat di awal, mendarat pelan (setara cubic-bezier(0.2,0,0,1) di CSS).
gsap.defaults({ ease: 'expo.out', duration: 0.8 });

export { gsap, ScrollTrigger };
