import { Link, usePage } from '@inertiajs/react';
import { Menu, X } from 'lucide-react';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { Logo } from '@/components/brand/logo';
import { Button } from '@/components/ui/button';
import { scrollToTarget } from '@/lib/motion';
import { cn } from '@/lib/utils';

const LINKS = [
    { label: 'Cari Kos', href: '/cari', match: '/cari' },
    { label: 'Cara Kerja', href: '/#cara-kerja', match: '#cara-kerja' },
    { label: 'Untuk Pemilik', href: '/#pemilik', match: '#pemilik' },
    { label: 'Bantuan', href: '/#bantuan', match: '#bantuan' },
];

/**
 * Navbar mengambang dari Figma. Terang di atas hero, berubah menjadi pill
 * Charcoal saat halaman digulir (frame "Navbar Transition").
 */
export function Navbar({ transparentTop = false }: { transparentTop?: boolean }) {
    const { auth } = usePage().props;
    const url = usePage().url;
    const [scrolled, setScrolled] = useState(false);
    const [overDark, setOverDark] = useState(false);
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const onScroll = () => {
            setScrolled(window.scrollY > 80);

            // Di atas section berlatar gelap (tanda `data-navbar="light"`), pill berubah putih agar kontras.
            const navCenter = window.innerWidth >= 768 ? 54 : 44;
            setOverDark(
                Array.from(document.querySelectorAll<HTMLElement>('[data-navbar="light"]')).some((el) => {
                    const box = el.getBoundingClientRect();

                    return box.top <= navCenter && box.bottom >= navCenter;
                }),
            );
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);

        return () => {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onScroll);
        };
    }, []);

    const dark = scrolled && !overDark;

    // Di beranda, link #section meluncur halus (Lenis) tanpa kunjungan Inertia baru.
    const smoothJump = (e: React.MouseEvent, match: string) => {
        if (!match.startsWith('#') || window.location.pathname !== '/') return;

        if (scrollToTarget(match)) {
            e.preventDefault();
            history.replaceState(history.state, '', match);
        }
    };

    // Menu aktif: halaman /cari, menu yang baru diklik, atau section beranda yang sedang terlihat.
    const path = url.split(/[?#]/)[0];
    const [clicked, setClicked] = useState<string | null>(null);
    const [spied, setSpied] = useState<string | null>(null);
    const lockSpyUntil = useRef(0);
    const activeLabel = path.startsWith('/cari') ? 'Cari Kos' : path === '/' ? (clicked ?? spied) : null;

    useEffect(() => {
        if (path !== '/') return;

        const sections = LINKS.filter((l) => l.match.startsWith('#'));
        const onScroll = () => {
            if (Date.now() < lockSpyUntil.current) return;

            // Section terakhir yang bagian atasnya sudah melewati navbar.
            let current: string | null = null;
            let best = -Infinity;

            for (const link of sections) {
                const top = document.getElementById(link.match.slice(1))?.getBoundingClientRect().top;

                if (top !== undefined && top <= 140 && top > best) {
                    best = top;
                    current = link.label;
                }
            }

            setClicked(null);
            setSpied(current);
        };

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => window.removeEventListener('scroll', onScroll);
    }, [path]);

    // Posisi & lebar garis bawah diukur dari link aktif; diukur ulang saat tebal huruf/ukuran berubah.
    const listRef = useRef<HTMLUListElement>(null);
    const [indicator, setIndicator] = useState<{ left: number; width: number } | null>(null);

    useLayoutEffect(() => {
        const measure = () => {
            const list = listRef.current;
            const el = activeLabel ? list?.querySelector<HTMLElement>(`[data-nav="${activeLabel}"]`) : null;

            if (!list || !el) {
                setIndicator((prev) => (prev ? { ...prev, width: 0 } : null));

                return;
            }

            const listBox = list.getBoundingClientRect();
            const box = el.getBoundingClientRect();
            setIndicator({ left: box.left - listBox.left, width: box.width });
        };

        measure();
        window.addEventListener('resize', measure);
        void document.fonts?.ready.then(measure);

        return () => window.removeEventListener('resize', measure);
    }, [activeLabel, dark]);

    return (
        <header className="fixed inset-x-0 top-0 z-[1000] px-3 pt-3 md:px-6 md:pt-4">
            <nav
                aria-label="Navigasi utama"
                className={cn(
                    'mx-auto flex h-16 max-w-[1362px] items-center justify-between rounded-[20px] px-4 transition-[background-color,box-shadow,max-width] duration-[600ms] ease-[cubic-bezier(0.65,0,0.35,1)] md:h-[76px] md:px-7',
                    dark
                        ? 'max-w-[1150px] bg-charcoal shadow-float'
                        : scrolled
                          ? 'max-w-[1150px] bg-smoke shadow-[0_12px_32px_rgba(0,0,0,0.28)]'
                          : transparentTop
                            ? 'bg-smoke/95 shadow-[0_8px_24px_rgba(37,37,37,0.08)] backdrop-blur'
                            : 'bg-smoke shadow-[0_8px_24px_rgba(37,37,37,0.08)]',
                )}
            >
                <Link href="/" className="shrink-0" aria-label="Seatap, beranda">
                    <Logo light={dark} animated />
                </Link>

                <ul ref={listRef} className="relative hidden items-center gap-7 lg:flex">
                    {LINKS.map((link) => {
                        const active = link.label === activeLabel;

                        return (
                            <li key={link.label}>
                                <Link
                                    href={link.href}
                                    data-nav={link.label}
                                    onClick={(e) => {
                                        lockSpyUntil.current = Date.now() + 1400;
                                        setClicked(link.label);
                                        smoothJump(e, link.match);
                                    }}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'relative block py-1.5 text-[15px] transition-colors duration-[600ms] ease-[cubic-bezier(0.65,0,0.35,1)]',
                                        dark ? 'text-smoke/80 hover:text-smoke' : 'text-ink/80 hover:text-ink',
                                        active && (dark ? 'font-semibold text-smoke' : 'font-semibold text-ink'),
                                    )}
                                >
                                    {link.label}
                                </Link>
                            </li>
                        );
                    })}
                    {/* Garis bawah yang meluncur ke menu aktif (Figma: Line di bawah "Cari Kos"). */}
                    <span
                        aria-hidden="true"
                        className={cn(
                            'pointer-events-none absolute bottom-0 left-0 h-0.5 rounded-full transition-[transform,width,opacity,background-color] duration-500 ease-[cubic-bezier(0.65,0,0.35,1)]',
                            dark ? 'bg-smoke' : 'bg-charcoal',
                            indicator ? 'opacity-100' : 'opacity-0',
                        )}
                        style={{ width: indicator?.width ?? 0, transform: `translateX(${indicator?.left ?? 0}px)` }}
                    />
                </ul>

                <div className="hidden items-center gap-3 lg:flex">
                    {auth.user ? (
                        <Button
                            asChild
                            variant={dark ? 'light' : 'default'}
                            className="h-11 rounded-xl px-6 text-sm transition-[background-color,color,scale] duration-[600ms] ease-[cubic-bezier(0.65,0,0.35,1)]"
                        >
                            <Link href={auth.user.home_url}>{auth.user.account_type === 'pemilik' ? 'Buka Dashboard' : 'Akun Saya'}</Link>
                        </Button>
                    ) : (
                        <>
                            <Link
                                href="/masuk"
                                className={cn(
                                    'px-4 py-2 text-sm font-semibold transition-colors duration-[600ms] ease-[cubic-bezier(0.65,0,0.35,1)]',
                                    dark ? 'text-smoke' : 'text-ink',
                                )}
                            >
                                Masuk
                            </Link>
                            <Button
                                asChild
                                variant={dark ? 'light' : 'default'}
                                className="h-11 rounded-xl px-7 text-sm transition-[background-color,color,scale] duration-[600ms] ease-[cubic-bezier(0.65,0,0.35,1)]"
                            >
                                <Link href="/daftar">Daftar</Link>
                            </Button>
                        </>
                    )}
                </div>

                <button
                    type="button"
                    className={cn(
                        'grid size-11 place-items-center rounded-xl transition-colors duration-[600ms] ease-[cubic-bezier(0.65,0,0.35,1)] lg:hidden',
                        dark ? 'text-smoke' : 'text-ink',
                    )}
                    onClick={() => setOpen((v) => !v)}
                    aria-expanded={open}
                    aria-label={open ? 'Tutup menu' : 'Buka menu'}
                >
                    {open ? <X className="size-6" /> : <Menu className="size-6" />}
                </button>
            </nav>

            {open && (
                <div className="mx-auto mt-2 max-w-[1362px] rounded-[20px] bg-smoke p-3 shadow-float lg:hidden">
                    {LINKS.map((link) => (
                        <Link
                            key={link.label}
                            href={link.href}
                            onClick={(e) => {
                                setOpen(false);
                                smoothJump(e, link.match);
                            }}
                            className="block rounded-xl px-4 py-3 text-[15px] font-medium hover:bg-ice"
                        >
                            {link.label}
                        </Link>
                    ))}
                    <div className="mt-2 grid grid-cols-2 gap-2 border-t border-line pt-3">
                        {auth.user ? (
                            <Button asChild className="col-span-2 h-12">
                                <Link href={auth.user.home_url}>{auth.user.account_type === 'pemilik' ? 'Buka Dashboard' : 'Akun Saya'}</Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild variant="outline" className="h-12">
                                    <Link href="/masuk">Masuk</Link>
                                </Button>
                                <Button asChild className="h-12">
                                    <Link href="/daftar">Daftar</Link>
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            )}
        </header>
    );
}
