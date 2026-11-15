import { Head, Link, router, usePage } from '@inertiajs/react';
import { ClipboardList, Heart, Search, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { PropertyCard } from '@/components/public/property-card';
import { EmptyState } from '@/components/shared/empty-state';
import { ApplicationCard } from '@/components/tenant/application-card';
import { Button } from '@/components/ui/button';
import type { Application, PropertyCard as Card } from '@/types';

/** Beranda pencari: sapaan + pencarian cepat, pengajuan aktif, favorit (UI/UX Brief 7.1). */
export default function SeekerHome({
    applications,
    favorites,
    preferences,
    recommended,
}: {
    applications: Application[];
    favorites: Card[];
    preferences: { summary: string[]; search_url: string } | null;
    recommended: Card[];
}) {
    const { auth } = usePage().props;
    const [q, setQ] = useState('');

    return (
        <>
            <Head title="Beranda" />
            <h1 className="text-[28px] font-semibold">Halo, {auth.user?.first_name}</h1>
            <p className="mt-1 text-[15px] text-ink-2">Mau cari kos di mana?</p>
            <form
                className="relative mt-5"
                role="search"
                onSubmit={(e) => {
                    e.preventDefault();
                    router.get('/akun/cari', q ? { lokasi: q } : {});
                }}
            >
                <Search className="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-ink-2" />
                <input
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder="Area, kampus, atau kantor"
                    aria-label="Lokasi"
                    className="h-12 w-full rounded-full border border-line bg-surface pr-28 pl-11 outline-none focus:border-charcoal"
                />
                <Button type="submit" className="absolute top-1 right-1 h-10 rounded-full px-5">
                    Cari
                </Button>
            </form>

            <section className="mt-8" aria-labelledby="cocok-judul">
                <div className="flex items-center justify-between gap-3">
                    <h2 id="cocok-judul" className="text-lg font-semibold">
                        Cocok untuk Anda
                    </h2>
                    {preferences && (
                        <Link href="/akun/profil#preferensi" className="text-sm font-semibold text-ink-2 hover:text-ink">
                            Ubah preferensi
                        </Link>
                    )}
                </div>
                {preferences ? (
                    <>
                        <p className="mt-1 text-[14px] text-ink-2">{preferences.summary.join(' · ')}</p>
                        {recommended.length ? (
                            <div className="mt-3 scrollbar-none flex snap-x gap-3 overflow-x-auto pb-2">
                                {recommended.map((p) => (
                                    <div key={p.id} className="w-[260px] shrink-0 snap-start">
                                        <PropertyCard property={p} />
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <EmptyState icon={<Search />} className="mt-3 bg-surface py-8">
                                Belum ada kos yang cocok dengan semua preferensi Anda. Coba longgarkan anggaran atau fasilitas.
                            </EmptyState>
                        )}
                        <Button asChild variant="outline" className="mt-3">
                            <Link href={preferences.search_url}>Lihat semua hasil</Link>
                        </Button>
                    </>
                ) : (
                    <EmptyState
                        icon={<SlidersHorizontal />}
                        className="mt-3 bg-surface py-8"
                        action={
                            <Button asChild>
                                <Link href="/akun/profil#preferensi">Atur preferensi</Link>
                            </Button>
                        }
                    >
                        Beri tahu kami lokasi tujuan, anggaran, dan fasilitas yang Anda butuhkan, supaya kos yang cocok muncul di sini.
                    </EmptyState>
                )}
            </section>

            <section className="mt-8">
                <div className="flex items-center justify-between">
                    <h2 className="text-lg font-semibold">Pengajuan aktif</h2>
                    <Link href="/akun/pengajuan" className="inline-flex min-h-10 items-center text-sm font-semibold text-ink-2 hover:text-ink">
                        Semua
                    </Link>
                </div>
                {applications.length ? (
                    <div className="mt-3 grid gap-3 md:grid-cols-2">
                        {applications.map((a) => (
                            <ApplicationCard key={a.id} application={a} />
                        ))}
                    </div>
                ) : (
                    <EmptyState icon={<ClipboardList />} className="mt-3 bg-surface py-8">
                        Belum ada pengajuan aktif. Temukan kos yang cocok lalu tekan Ajukan Sewa.
                    </EmptyState>
                )}
            </section>

            <section className="mt-8">
                <h2 className="text-lg font-semibold">Favorit</h2>
                {favorites.length ? (
                    <div className="mt-3 scrollbar-none flex snap-x gap-3 overflow-x-auto pb-2">
                        {favorites.map((p) => (
                            <div key={p.id} className="w-[260px] shrink-0 snap-start">
                                <PropertyCard property={p} />
                            </div>
                        ))}
                    </div>
                ) : (
                    <EmptyState icon={<Heart />} className="mt-3 bg-surface py-8">
                        Simpan kos yang Anda suka dengan menekan ikon hati.
                    </EmptyState>
                )}
            </section>
        </>
    );
}
