import { Link, usePage, router } from '@inertiajs/react';
import { Seo, type SeoData } from '@/components/seo/seo';
import { ArrowRight, BadgeCheck, BellRing, ChartNoAxesCombined, CircleCheck, Megaphone, Plus, RefreshCw, SearchX, Users, Wrench } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import { WalletIcon } from '@/components/icons/wallet-icon';
import { AreaCarousel } from '@/components/public/area-carousel';
import { FeaturedCard, PropertyCard } from '@/components/public/property-card';
import { PropertyMap } from '@/components/public/lazy-maps';
import { SearchPanel } from '@/components/public/search-panel';
import PublicLayout from '@/layouts/public-layout';
import { MOTION_OK, scrollToTarget, useMotion } from '@/lib/motion';
import { cn } from '@/lib/utils';
import type { PropertyCard as Card } from '@/types';
import { responsive } from '@/lib/image';

type Props = {
    /** null sampai pengunjung menekan "Cari Kos". */
    nearby: {
        filters: Record<string, string>;
        total: number;
        center: { lat: number; lng: number; label: string } | null;
        expanded: { radius_km: number; nearest_km: number; nearest_name: string; nearest_place: string } | null;
        items: Card[];
    } | null;
    featured: Card[];
    areas: { slug: string; name: string; full_name: string; image: string; count: number }[];
    totalAvailable: number;
    seo: SeoData;
};

const FILTERS = [
    { value: 'semua', label: 'Semua' },
    { value: 'putra', label: 'Putra' },
    { value: 'putri', label: 'Putri' },
    { value: 'campur', label: 'Campur' },
    { value: 'eksklusif', label: 'Eksklusif' },
];

// FAQ sesuai alur dana yang disepakati: Seatap tidak menampung dana (UI/UX Brief 10.1).
const FAQ = [
    {
        q: 'Bagaimana cara Seatap memastikan kamar benar-benar kosong?',
        a: 'Status kamar diambil langsung dari sistem pengelolaan yang dipakai pemilik kos. Saat kamar terisi atau dipesan, kamar tersebut otomatis tidak tampil sebagai tersedia.',
    },
    {
        q: 'Apakah pembayaran sewa dijamin aman?',
        a: 'Ya. Pembayaran diproses oleh Xendit, mitra payment gateway resmi, dan diteruskan langsung ke akun pemilik kos. Seatap tidak menyimpan data kartu, rekening, atau e-wallet Anda.',
    },
    {
        q: 'Bagaimana sistem deposit uang jaminan sewa kamar?',
        a: 'Besaran deposit ditentukan pemilik kos dan tercantum di halaman detail kos. Deposit ditagihkan bersama tagihan pertama dan tercatat di riwayat penghunian Anda. Pengembalian deposit mengikuti peraturan kos dan diproses langsung oleh pemilik.',
    },
    {
        q: 'Apa yang terjadi jika fasilitas kamar (seperti AC/WiFi) rusak saat ditempati?',
        a: 'Laporkan lewat menu Keluhan di akun penghuni, lengkap dengan foto. Pemilik kos langsung menerima notifikasi, dan Anda bisa memantau statusnya dari Menunggu, Diproses, hingga Selesai.',
    },
    {
        q: 'Apakah bisa bayar per 3 bulan atau langsung tahunan?',
        a: 'Bisa, jika pemilik kos mengizinkannya. Pilihan durasi pembayaran (1, 3, 6, atau 12 bulan) tampil di halaman detail kos saat Anda mengajukan sewa.',
    },
];

export default function Home({ nearby, featured, areas, totalAvailable, seo }: Props) {
    const company = usePage().props.company;
    const [filter, setFilter] = useState('semua');
    const [hovered, setHovered] = useState<string | null>(null);
    const [openFaq, setOpenFaq] = useState(1);
    const [searching, setSearching] = useState(false);

    // Pencarian di hero tetap di beranda: hanya prop `nearby` yang dimuat ulang, lalu digulir ke hasil.
    const search = (query: Record<string, string>) => {
        router.get(
            '/',
            { ...query, cari: '1' },
            {
                only: ['nearby'],
                preserveState: true,
                preserveScroll: true,
                onStart: () => setSearching(true),
                onFinish: () => setSearching(false),
                onSuccess: () => requestAnimationFrame(() => scrollToTarget('#hasil-pencarian', -110)),
            },
        );
    };

    const resultsRef = useRef<HTMLElement>(null);

    // Hasil muncul bertahap setiap kali pencarian baru selesai: panel daftar naik, peta terbuka dari tengah,
    // kartu kos menyusul satu per satu dan angka hasil menghitung naik. Pin peta dianimasikan PropertyMap (flyIn).
    useMotion(
        ({ gsap, ScrollTrigger }) => {
            ScrollTrigger.refresh();

            if (!nearby) return;

            gsap.matchMedia().add(MOTION_OK, () => {
                const counter = { value: 0 };
                const total = resultsRef.current?.querySelector<HTMLElement>('[data-result-total]');

                gsap.timeline({ delay: 0.15, defaults: { ease: 'expo.out' } })
                    .from('[data-result-list]', { y: 56, autoAlpha: 0, duration: 1.1, clearProps: 'transform,opacity,visibility' })
                    .fromTo(
                        '[data-result-map]',
                        { clipPath: 'inset(10% 10% 10% 10% round 28px)', autoAlpha: 0 },
                        { clipPath: 'inset(0% 0% 0% 0% round 28px)', autoAlpha: 1, duration: 1.4, ease: 'expo.inOut', clearProps: 'clipPath,opacity,visibility' },
                        0.1,
                    )
                    .to(
                        counter,
                        {
                            value: nearby.total,
                            duration: 1,
                            ease: 'power2.out',
                            onUpdate: () => {
                                if (total) total.textContent = String(Math.round(counter.value));
                            },
                        },
                        0.2,
                    )
                    .from('[data-result-card]', { y: 32, scale: 0.96, autoAlpha: 0, duration: 0.8, stagger: 0.08, clearProps: 'transform,opacity,visibility' }, 0.35)
                    .from('[data-result-more]', { y: 12, autoAlpha: 0, duration: 0.6, clearProps: 'transform,opacity,visibility' }, '-=0.4');
            });
        },
        { scope: resultsRef, dependencies: [nearby] },
    );

    const shown = useMemo(
        () => featured.filter((p) => (filter === 'semua' ? true : filter === 'eksklusif' ? p.is_exclusive : p.gender.value === filter)).slice(0, 3),
        [featured, filter],
    );

    const heroRef = useRef<HTMLElement>(null);
    const stepsRef = useRef<HTMLOListElement>(null);

    // Animasi masuk hero (foto zoom, judul naik per baris, teks & panel pencarian) ada di CSS (`.hero-intro` di app.css)
    // agar berjalan sejak HTML hasil SSR tampil, tanpa menunggu JS. Di sini hanya parallax saat digulir.
    useMotion(
        ({ gsap }) => {
            gsap.matchMedia().add(MOTION_OK, () => {
                gsap.to('[data-hero-photo-wrap]', {
                    yPercent: 14,
                    ease: 'none',
                    scrollTrigger: { trigger: heroRef.current, start: 'top top', end: 'bottom top', scrub: true },
                });
            });
        },
        { scope: heroRef },
    );

    // Cara kerja: garis penghubung "tergambar" mengikuti scroll, angka muncul bergantian.
    useMotion(
        ({ gsap }) => {
            gsap.matchMedia().add(MOTION_OK, () => {
                gsap.from('[data-steps-line]', {
                    scaleX: 0,
                    ease: 'none',
                    scrollTrigger: { trigger: stepsRef.current, start: 'top 85%', end: 'top 50%', scrub: 0.6 },
                });
                gsap.from('[data-step-number]', {
                    scale: 0.4,
                    autoAlpha: 0,
                    duration: 0.9,
                    ease: 'back.out(1.8)',
                    stagger: 0.18,
                    clearProps: 'transform,opacity,visibility',
                    scrollTrigger: { trigger: stepsRef.current, start: 'top 80%', once: true },
                });
                gsap.from('[data-step-text]', {
                    y: 32,
                    autoAlpha: 0,
                    stagger: 0.18,
                    delay: 0.15,
                    clearProps: 'transform,opacity,visibility',
                    scrollTrigger: { trigger: stepsRef.current, start: 'top 80%', once: true },
                });
            });
        },
        { scope: stepsRef },
    );

    return (
        <PublicLayout transparentTop>
            <Seo seo={seo} />

            {/* Hero */}
            <section ref={heroRef} className="hero-intro relative isolate z-10 flex min-h-[760px] flex-col justify-between pt-28 pb-10 md:min-h-[1018px] md:pt-[180px]">
                <div className="absolute inset-0 -z-10 overflow-hidden">
                    <div data-hero-photo-wrap className="size-full will-change-transform">
                        <img
                            data-hero-photo
                            // Di HP foto tertutup gradasi putih: versi 768 px sudah cukup tajam dan setengah ukurannya.
                            {...responsive('/images/hero.jpg', '(max-width: 767px) 60vw, 100vw')}
                            alt="Bangunan kos modern bercat putih dengan kanopi hitam"
                            className="size-full object-cover object-[70%_center]"
                            fetchPriority="high"
                            decoding="async"
                        />
                    </div>
                </div>
                {/* Gradasi hanya di HP agar teks tetap terbaca; di desktop foto tampil utuh seperti Figma. */}
                <div className="absolute inset-0 -z-10 bg-gradient-to-r from-white/80 via-white/40 to-transparent md:hidden" />
                <div className="container-page">
                    <h1 className="max-w-[810px] font-display text-[40px] leading-[1.08] font-semibold tracking-[-0.03em] text-charcoal md:text-[68px]">
                        <span className="block overflow-hidden pb-[0.08em]">
                            <span data-hero-line className="block">
                                Temukan Kos
                            </span>
                        </span>
                        <span className="block overflow-hidden pb-[0.08em]">
                            <span data-hero-line className="block">
                                Impian Anda
                            </span>
                        </span>
                    </h1>
                    <p data-hero-copy className="mt-6 max-w-[420px] text-lg leading-[1.54] font-medium text-charcoal md:text-[22px]">
                        Ketersediaan kamar langsung dari pemiliknya. Bayar sewa online, tanpa kirim bukti transfer.
                    </p>
                </div>
                <div data-hero-search className="container-page mt-12 flex justify-center">
                    <SearchPanel onSearch={search} processing={searching} />
                </div>
            </section>

            {/* Hasil pencarian + peta — baru tampil setelah "Cari Kos" ditekan */}
            {nearby && (
                <section
                    ref={resultsRef}
                    id="hasil-pencarian"
                    aria-labelledby="sekitar"
                    aria-busy={searching}
                    className={cn('container-page mt-16 transition-[opacity,filter] duration-500 md:mt-[88px]', searching && 'opacity-50 blur-[2px]')}
                >
                    <div className="mx-auto grid max-w-[1150px] gap-4 lg:grid-cols-2 lg:gap-[18px]">
                        <div data-result-list className="flex flex-col rounded-[28px] bg-ice p-4 md:p-7">
                            <h2 id="sekitar" className="font-display text-[20px] font-medium tracking-normal md:text-[22px]">
                                <span data-result-total>{nearby.total}</span> kos ditemukan
                                {nearby.center?.label || nearby.filters.lokasi ? ` di sekitar ${nearby.center?.label ?? nearby.filters.lokasi}` : ''}
                            </h2>
                            <div className="mt-4 border-t border-charcoal" />
                            {nearby.expanded && (
                                <p className="mt-4 rounded-2xl bg-smoke px-4 py-3 text-[14px] text-ink-2" role="status">
                                    Belum ada kos dalam {nearby.expanded.radius_km} km dari lokasi ini. Menampilkan kos terdekat: {nearby.expanded.nearest_name}
                                    {nearby.expanded.nearest_place ? ` (${nearby.expanded.nearest_place})` : ''}, {nearby.expanded.nearest_km} km dari sini.
                                </p>
                            )}
                            {nearby.items.length > 0 ? (
                                <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                    {nearby.items.map((p) => (
                                        <div key={p.id} data-result-card className="grid">
                                            <PropertyCard property={p} active={hovered === p.slug} onHover={setHovered} />
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <div className="flex flex-1 flex-col items-center justify-center gap-3 py-16 text-center">
                                    <SearchX className="size-8 text-ink-3" strokeWidth={1.5} />
                                    <p className="max-w-[300px] text-sm text-ink-2">Belum ada kos tersedia untuk pencarian ini. Coba lokasi lain atau longgarkan kisaran harga.</p>
                                </div>
                            )}
                            {nearby.total > 0 && (
                                <Link
                                    href={`/cari?${new URLSearchParams(nearby.filters).toString()}`}
                                    data-result-more
                                    className="group/link mt-auto flex items-center justify-center gap-2 pt-4 text-sm font-semibold hover:underline"
                                >
                                    Lihat semua hasil <ArrowRight className="size-4 transition-transform duration-300 group-hover/link:translate-x-1" />
                                </Link>
                            )}
                        </div>
                        <div data-result-map data-lenis-prevent className="relative min-h-[360px] overflow-hidden rounded-[28px] border border-ice lg:min-h-[691px]">
                            <PropertyMap
                                key={JSON.stringify(nearby.filters)}
                                flyIn
                                className="absolute inset-0"
                                center={nearby.center}
                                activeSlug={hovered}
                                markers={nearby.items.map((p) => ({ slug: p.slug, name: p.name, lat: p.lat, lng: p.lng, price: p.price_from }))}
                            />
                        </div>
                    </div>
                </section>
            )}

            {/* Tiga keunggulan */}
            <section className="container-page mt-16 md:mt-20" aria-label="Keunggulan Seatap">
                <div data-reveal data-reveal-stagger className="mx-auto grid max-w-[1150px] gap-6 md:grid-cols-3 md:gap-[18px]">
                    <ValueCard
                        dark
                        icon={<RefreshCw />}
                        title="Status kamar diperbarui langsung oleh pemilik"
                        body="Tidak ada lagi cerita datang jauh-jauh ternyata kamar sudah penuh. Stok kamar terhubung langsung ke dashboard pemilik di Seatap."
                        foot="Tersinkron dengan data pemilik kos"
                    />
                    <ValueCard
                        icon={<WalletIcon />}
                        title="Bayar via QRIS, Virtual Account, e‑wallet"
                        body="Status tagihan berubah otomatis setelah pembayaran diterima. Tidak perlu simpan screenshot atau kirim bukti transfer ke pemilik kos."
                        foot="Bukti bayar digital otomatis terbit"
                    />
                    <ValueCard
                        dark
                        icon={<Wrench />}
                        title="Keluhan dilacak sampai selesai"
                        body="Laporan kerusakan langsung diterima pemilik kos. Keluhan AC bocor atau air mati tercatat rapi lengkap dengan statusnya."
                        foot="Linimasa status yang transparan"
                    />
                </div>
            </section>

            {/* Kos siap huni */}
            <section className="container-page mt-24 md:mt-32" aria-labelledby="siap-huni">
                <div className="mx-auto max-w-[1150px] text-center">
                    <h2 data-reveal id="siap-huni" className="font-display text-[32px] leading-tight font-semibold tracking-normal md:text-[48px]">
                        Kos Siap Huni Minggu Ini
                    </h2>
                    <p data-reveal className="mt-3 text-sm text-ink">
                        Kos terverifikasi yang masih memiliki kamar kosong, langsung dari data pemiliknya.
                    </p>
                    <div data-reveal data-reveal-stagger className="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-5 md:gap-[18px]" role="tablist" aria-label="Filter tipe kos">
                        {FILTERS.map((f) => (
                            <button
                                key={f.value}
                                role="tab"
                                aria-selected={filter === f.value}
                                onClick={() => setFilter(f.value)}
                                className={cn(
                                    'h-11 rounded-full border text-base font-semibold transition-[background-color,color,scale] duration-300 active:scale-[0.97]',
                                    filter === f.value ? 'border-charcoal bg-charcoal text-smoke' : 'border-charcoal bg-smoke text-ink hover:bg-ice',
                                    f.value === 'semua' && 'col-span-2 sm:col-span-1',
                                )}
                            >
                                {f.label}
                            </button>
                        ))}
                    </div>
                    <div data-reveal data-reveal-stagger className="mt-9 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-[18px]">
                        {shown.map((p) => (
                            <FeaturedCard key={p.id} property={p} />
                        ))}
                        {shown.length === 0 && <p className="col-span-full py-16 text-ink-2">Belum ada kos dengan kriteria ini yang tersedia.</p>}
                    </div>
                    <Link
                        href="/cari"
                        className="group/link mt-12 inline-flex h-[54px] items-center gap-3 rounded-full bg-ice px-8 text-sm font-semibold transition-[background-color,color,scale] duration-300 hover:bg-charcoal hover:text-smoke active:scale-[0.97]"
                    >
                        {totalAvailable > 0 ? `Lihat semua ${totalAvailable} kos tersedia` : 'Lihat semua kos'}
                        <ArrowRight className="size-4 transition-transform duration-300 group-hover/link:translate-x-1" />
                    </Link>
                </div>
            </section>

            {/* Area & kampus */}
            <section className="mt-24 md:mt-32" aria-labelledby="area">
                <div data-reveal className="container-page text-center">
                    <p className="text-base font-semibold">Destinasi Favorit</p>
                    <h2 id="area" className="mt-3 font-display text-[32px] leading-tight font-semibold tracking-normal md:text-[48px]">
                        Cari kos dekat kampus atau kawasan kantor
                    </h2>
                </div>
                <AreaCarousel areas={areas} />
            </section>

            {/* Untuk penghuni */}
            <section className="mt-20 bg-ice py-16 md:mt-28 md:py-24" aria-labelledby="penghuni">
                <div className="container-page mx-auto grid max-w-[1150px] items-center gap-12 lg:grid-cols-[1fr_1.3fr]">
                    <div data-reveal="left">
                        <span className="inline-flex h-10 items-center gap-2 rounded-full bg-charcoal px-4 text-xs font-semibold text-smoke">
                            <Users className="size-4" /> Penghuni Seatap
                        </span>
                        <h2 id="penghuni" className="mt-6 font-display text-[34px] leading-[1.15] font-semibold tracking-normal md:text-[48px]">
                            Bayar kos tanpa repot transfer manual
                        </h2>
                        <p className="mt-5 max-w-[495px] text-base leading-[1.4] font-medium md:text-lg">
                            Tidak ada lagi kecanggungan menagih kuitansi atau repot mengunggah bukti transfer setiap awal bulan. Dari tagihan bulanan hingga laporan kerusakan,
                            semua tercatat rapi di akun Anda.
                        </p>
                        <ul className="mt-8 space-y-4">
                            {[
                                'Tagihan bulanan dan link bayar dikirim langsung ke WhatsApp Anda.',
                                'Laporan keluhan langsung diterima pemilik kos, lengkap dengan statusnya.',
                                'Riwayat pembayaran dan bukti bayar tersimpan di satu tempat.',
                            ].map((item) => (
                                <li key={item} className="flex items-start gap-3 text-[15px] leading-6 font-medium">
                                    <CircleCheck className="mt-0.5 size-6 shrink-0 fill-charcoal text-smoke" />
                                    {item}
                                </li>
                            ))}
                        </ul>
                        <div className="mt-10 flex flex-wrap items-center gap-3">
                            {['QRIS', 'Virtual Account', 'e-wallet'].map((m) => (
                                <span key={m} className="rounded-full border border-charcoal/20 bg-smoke px-4 py-2 text-sm font-semibold">
                                    {m}
                                </span>
                            ))}
                            <p className="w-full text-sm font-semibold text-ink-2">Bayar lewat QRIS, Virtual Account, atau e-wallet.</p>
                        </div>
                    </div>
                    <div data-reveal="scale" data-reveal-stagger className="grid grid-cols-2 gap-[18px]">
                        <img
                            src="/images/kos/kos-5.jpg"
                            alt="Lorong kos dua lantai dengan pintu kayu"
                            loading="lazy"
                            className="col-span-2 aspect-[659/431] w-full rounded-[18px] object-cover"
                        />
                        <img src="/images/kos/kos-6.jpg" alt="Bangunan kos tampak samping" loading="lazy" className="aspect-[320/262] w-full rounded-2xl object-cover" />
                        <img src="/images/kos/kos-7.jpg" alt="Deretan pintu kamar kos" loading="lazy" className="aspect-[320/262] w-full rounded-2xl object-cover" />
                    </div>
                </div>
            </section>

            {/* Cara kerja */}
            <section id="cara-kerja" className="container-page scroll-mt-28 py-20 md:py-28" aria-labelledby="langkah">
                <div className="mx-auto max-w-[1150px] text-center">
                    <div data-reveal>
                        <p className="text-lg font-semibold md:text-xl">Simpel & Transparan</p>
                        <h2 id="langkah" className="mt-3 font-display text-[32px] leading-tight font-semibold tracking-normal md:text-[48px]">
                            Hanya 3 Langkah Menuju Kos Idaman
                        </h2>
                        <p className="mx-auto mt-4 max-w-[1036px] text-base font-semibold md:text-xl">
                            Didesain khusus untuk Anda yang sibuk kuliah atau bekerja dan butuh kepastian tempat tinggal tanpa ribet.
                        </p>
                    </div>
                    <ol ref={stepsRef} className="relative mt-14 grid gap-12 md:grid-cols-3 md:gap-8">
                        {/* Garis penghubung antar angka (desktop). */}
                        <span aria-hidden="true" data-steps-line className="absolute top-[61px] right-[16.66%] left-[16.66%] hidden h-0.5 origin-left bg-charcoal/15 md:block" />
                        {[
                            [
                                'Cari & Filter Sesuai Budget',
                                'Bandingkan harga, fasilitas, dan jarak ke kampus atau kantor. Hanya kos dengan kamar yang benar-benar kosong yang tampil.',
                            ],
                            [
                                'Ajukan Sewa & Kunci Kamar',
                                'Ajukan sewa langsung dari halaman kos. Setelah pemilik menyetujui, kamar dipesankan untuk Anda dan tagihan pertama dikirim.',
                            ],
                            [
                                'Tempati kamar & bayar sewa online',
                                'Setelah tagihan pertama lunas, Anda resmi menjadi penghuni. Bulan berikutnya cukup bayar lewat QRIS, VA, atau e-wallet.',
                            ],
                        ].map(([title, body], i) => (
                            <li key={title} className="group relative flex flex-col items-center">
                                <span
                                    data-step-number
                                    className="grid size-[100px] place-items-center rounded-full bg-charcoal font-display text-[52px] font-semibold text-smoke ring-8 ring-smoke transition-[scale] duration-500 ease-[cubic-bezier(0.2,0,0,1)] group-hover:scale-105 md:size-[122px] md:text-[64px]"
                                >
                                    {i + 1}
                                </span>
                                <div data-step-text>
                                    <h3 className="mt-6 text-[20px] font-semibold tracking-normal md:text-[22px]">{title}</h3>
                                    <p className="mx-auto mt-3 max-w-[371px] text-base leading-[1.6]">{body}</p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </div>
            </section>

            {/* Untuk pemilik */}
            <section id="pemilik" data-navbar="light" className="scroll-mt-24 bg-charcoal py-20 text-smoke md:py-28" aria-labelledby="pemilik-judul">
                <div className="container-page mx-auto max-w-[1150px]">
                    <div className="grid items-center gap-10 lg:grid-cols-[384px_1fr] lg:gap-20">
                        <img
                            data-reveal="left"
                            src="/images/kos/kos-8.jpg"
                            alt="Lorong kos yang rapi dengan pintu kamar berderet"
                            loading="lazy"
                            className="aspect-[384/269] w-full rounded-xl object-cover"
                        />
                        <div data-reveal="right">
                            <h2 id="pemilik-judul" className="font-display text-[32px] leading-[1.15] font-semibold tracking-normal text-smoke md:text-[48px]">
                                Punya Kos? Kelola Kamar, Tagihan, dan Pemasukan dalam Satu Dashboard.
                            </h2>
                            <p className="mt-5 max-w-[621px] text-base leading-[1.4] text-white md:text-lg">
                                Tinggalkan cara lama mencatat di buku tulis atau menagih satu-satu lewat pesan WhatsApp. Seatap membantu Anda mengelola kamar, penghuni, dan tagihan
                                dengan penagihan otomatis dan pembukuan digital.
                            </p>
                        </div>
                    </div>
                    <div data-reveal data-reveal-stagger className="mt-14 grid gap-5 md:grid-cols-3">
                        {[
                            [BellRing, 'Pengingat tagihan via WhatsApp', 'Link bayar resmi terkirim otomatis H-3 sebelum jatuh tempo.'],
                            [ChartNoAxesCombined, 'Pembukuan otomatis', 'Laporan pemasukan, pengeluaran, dan laba bersih bulanan.'],
                            [Megaphone, 'Tampil di pencarian sekitar kampus', 'Kamar kosong Anda tampil bagi pencari kos di sekitar lokasi properti.'],
                        ].map(([Icon, title, body]) => {
                            const I = Icon as typeof BellRing;

                            return (
                                <div
                                    key={title as string}
                                    className="group rounded-3xl bg-smoke p-8 text-ink transition-[translate,box-shadow] duration-500 ease-[cubic-bezier(0.2,0,0,1)] hover:-translate-y-1.5 hover:shadow-[0_24px_48px_rgba(0,0,0,0.35)]"
                                >
                                    <I
                                        className="size-7 transition-transform duration-500 ease-[cubic-bezier(0.2,0,0,1)] group-hover:scale-110 group-hover:-rotate-6"
                                        strokeWidth={1.75}
                                    />
                                    <h3 className="mt-5 font-sans text-xl font-semibold tracking-normal">{title as string}</h3>
                                    <p className="mt-3 text-[15px] leading-normal">{body as string}</p>
                                </div>
                            );
                        })}
                    </div>
                    <div data-reveal className="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                        <Link
                            href="/daftar?peran=pemilik"
                            className="flex h-[52px] w-full items-center justify-center rounded-full bg-smoke px-10 text-[15px] font-semibold text-ink transition-[background-color,scale] duration-300 hover:bg-white active:scale-[0.97] sm:w-auto"
                        >
                            Daftarkan kos gratis
                        </Link>
                        {company.whatsapp && (
                            <a
                                href={`https://wa.me/${company.whatsapp}?text=${encodeURIComponent('Halo Seatap, saya ingin konsultasi tentang pengelolaan kos.')}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex h-[52px] w-full items-center justify-center rounded-full border border-smoke px-10 text-[15px] font-semibold text-smoke transition-[background-color,scale] duration-300 hover:bg-white/10 active:scale-[0.97] sm:w-auto"
                            >
                                Konsultasi Tim Seatap
                            </a>
                        )}
                    </div>
                </div>
            </section>

            {/* FAQ */}
            <section id="bantuan" className="container-page scroll-mt-28 py-20 md:py-28" aria-labelledby="faq">
                <div className="mx-auto max-w-[1150px]">
                    <div data-reveal className="text-center">
                        <h2 id="faq" className="font-display text-[32px] leading-tight font-semibold tracking-normal md:text-[48px]">
                            Pertanyaan Sering Diajukan
                        </h2>
                        <p className="mx-auto mt-4 max-w-[852px] text-base font-semibold md:text-xl">
                            Segala hal yang perlu Anda ketahui tentang bertransaksi dan menyewa kamar di Seatap.
                        </p>
                    </div>
                    <div data-reveal data-reveal-stagger className="mt-12 space-y-3">
                        {FAQ.map((item, i) => {
                            const open = openFaq === i;

                            return (
                                <div key={item.q} className={cn('rounded-3xl transition-colors duration-300', open ? 'bg-[#e6e9eb]' : 'bg-ice hover:bg-[#e9ecee]')}>
                                    <button
                                        type="button"
                                        className="flex w-full items-center justify-between gap-6 px-6 py-5 text-left md:px-9 md:py-6"
                                        aria-expanded={open}
                                        onClick={() => setOpenFaq(open ? -1 : i)}
                                    >
                                        <span className="text-base font-semibold md:text-lg">{item.q}</span>
                                        <span
                                            className={cn(
                                                'grid size-10 shrink-0 place-items-center rounded-full transition-[background-color,color,rotate] duration-500 ease-[cubic-bezier(0.2,0,0,1)]',
                                                open ? 'rotate-45 bg-smoke text-ink' : 'bg-charcoal text-smoke',
                                            )}
                                        >
                                            <Plus className="size-5" />
                                        </span>
                                    </button>
                                    {/* Buka-tutup halus: tinggi dianimasikan lewat grid-template-rows 0fr → 1fr. */}
                                    <div
                                        className={cn(
                                            'grid transition-[grid-template-rows] duration-500 ease-[cubic-bezier(0.2,0,0,1)]',
                                            open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]',
                                        )}
                                        aria-hidden={!open}
                                    >
                                        <div className="overflow-hidden">
                                            <p
                                                className={cn(
                                                    'max-w-[720px] px-6 pb-7 text-[15px] leading-relaxed transition-opacity duration-500 md:px-9 md:text-base',
                                                    open ? 'opacity-100' : 'opacity-0',
                                                )}
                                            >
                                                {item.a}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                    <p className="mt-8 flex items-center justify-center gap-2 text-sm text-ink-2">
                        <BadgeCheck className="size-4" /> Pembayaran diproses oleh Xendit.
                    </p>
                </div>
            </section>
        </PublicLayout>
    );
}

/** Kartu keunggulan dengan lekukan ikon di kanan atas (Figma: Group 55–57). */
function ValueCard({ dark = false, icon, title, body, foot }: { dark?: boolean; icon: React.ReactNode; title: string; body: string; foot: string }) {
    return (
        <article className="group relative h-full transition-[translate] duration-500 ease-[cubic-bezier(0.2,0,0,1)] hover:-translate-y-1.5">
            <div className={cn('flex h-full flex-col rounded-[22px] p-7 pb-6 shadow-[0_18px_30px_rgba(37,37,37,0.18)]', dark ? 'bg-charcoal text-smoke' : 'bg-ice text-ink')}>
                {/* Ruang kanan dikosongkan untuk lingkaran ikon agar judul tidak tertimpa. */}
                <h3 className={cn('min-h-[3.75em] pr-16 text-[22px] leading-[1.25] font-semibold tracking-normal', dark ? 'text-white' : 'text-ink')}>{title}</h3>
                <p className="mt-4 mb-5 text-sm leading-[1.5]">{body}</p>
                <div className={cn('mt-auto border-t pt-3 text-sm', dark ? 'border-smoke/80' : 'border-charcoal')}>{foot}</div>
            </div>
            <span className="absolute -top-3 -right-3 grid size-[84px] place-items-center rounded-full bg-smoke transition-[rotate] duration-500 ease-[cubic-bezier(0.2,0,0,1)] group-hover:rotate-[-12deg]">
                <span className={cn('grid size-16 place-items-center rounded-full [&_svg]:size-8', dark ? 'bg-charcoal text-smoke' : 'bg-ice text-ink')}>{icon}</span>
            </span>
        </article>
    );
}
