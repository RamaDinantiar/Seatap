import { Link, usePage } from '@inertiajs/react';
import { ClipboardList, Heart, Home, LogOut, MessageSquare, MessageSquareWarning, Receipt, Search, User, DoorOpen } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { Logo } from '@/components/brand/logo';
import { LogoutDialog } from '@/components/shared/logout-dialog';
import { cn } from '@/lib/utils';

/** Area penyewa: dirancang untuk HP dulu, dengan bottom navigation 5 item (UI/UX Brief 5). */
export default function TenantLayout({ children }: { children: ReactNode }) {
    const { auth, isOccupant, unreadMessages } = usePage().props;
    const url = usePage().url.split('?')[0];
    const [logoutOpen, setLogoutOpen] = useState(false);

    const items = isOccupant
        ? [
              { label: 'Beranda', href: '/akun', icon: Home, exact: true },
              { label: 'Kamar', href: '/akun/kamar', icon: DoorOpen },
              { label: 'Tagihan', href: '/akun/tagihan', icon: Receipt, also: ['/akun/riwayat'] },
              { label: 'Keluhan', href: '/akun/keluhan', icon: MessageSquareWarning },
              { label: 'Profil', href: '/akun/profil', icon: User },
          ]
        : [
              { label: 'Beranda', href: '/akun', icon: Home, exact: true },
              { label: 'Cari', href: '/akun/cari', icon: Search },
              { label: 'Pengajuan', href: '/akun/pengajuan', icon: ClipboardList, also: ['/akun/tagihan'] },
              { label: 'Favorit', href: '/akun/favorit', icon: Heart },
              { label: 'Profil', href: '/akun/profil', icon: User },
          ];

    const active = (item: (typeof items)[number]) =>
        'exact' in item && item.exact ? url === item.href : url.startsWith(item.href) || ('also' in item && item.also?.some((a) => url.startsWith(a)));

    // Halaman cari memakai lebar penuh (daftar + peta), halaman akun lain tetap terpusat.
    const wide = url.startsWith('/akun/cari');

    return (
        <div className="min-h-screen bg-bg-app">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[1100] focus:rounded-lg focus:bg-charcoal focus:px-4 focus:py-2 focus:text-smoke"
            >
                Lewati ke konten
            </a>
            <header className="sticky top-0 z-30 border-b border-line bg-bg/95 backdrop-blur">
                <div className={cn('mx-auto flex h-16 items-center justify-between px-4 md:px-6', wide ? 'max-w-none lg:px-8' : 'max-w-5xl')}>
                    <Link href="/akun" aria-label="Seatap, beranda akun">
                        <Logo className="[&_img]:h-[18px] [&_svg]:h-[28px]" />
                    </Link>
                    <nav className="hidden items-center gap-1 md:flex" aria-label="Menu akun">
                        {items.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn('rounded-xl px-3.5 py-2 text-sm', active(item) ? 'bg-surface-muted font-semibold text-ink' : 'text-ink-2 hover:text-ink')}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                    <div className="flex items-center gap-2">
                        <Link
                            href="/akun/pesan"
                            className={cn(
                                'relative grid size-10 place-items-center rounded-xl hover:bg-ice',
                                url.startsWith('/akun/pesan') ? 'bg-surface-muted text-ink' : 'text-ink-2',
                            )}
                            aria-label={unreadMessages ? `Pesan, ${unreadMessages} belum dibaca` : 'Pesan'}
                        >
                            <MessageSquare className="size-5" strokeWidth={1.75} />
                            {unreadMessages > 0 && <span className="absolute top-2 right-2 size-2.5 rounded-full bg-danger ring-2 ring-bg" />}
                        </Link>
                        <span className="hidden text-sm font-semibold sm:inline">{auth.user?.first_name}</span>
                        <button
                            type="button"
                            onClick={() => setLogoutOpen(true)}
                            className="grid size-10 place-items-center rounded-xl text-ink-2 hover:bg-ice"
                            aria-label="Keluar"
                        >
                            <LogOut className="size-5" strokeWidth={1.75} />
                        </button>
                    </div>
                </div>
            </header>

            <main id="konten" tabIndex={-1} className={cn('mx-auto outline-none', wide ? 'max-w-none' : 'max-w-5xl px-4 pt-5 pb-28 md:px-6 md:pt-8 md:pb-12')}>
                {children}
            </main>

            <nav className="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-bg pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Navigasi bawah">
                <ul className="grid grid-cols-5">
                    {items.map((item) => {
                        const on = active(item);

                        return (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    aria-current={on ? 'page' : undefined}
                                    className={cn('flex h-16 flex-col items-center justify-center gap-1 text-[11px]', on ? 'font-semibold text-ink' : 'text-ink-2')}
                                >
                                    <item.icon className="size-[22px]" strokeWidth={on ? 2.2 : 1.75} />
                                    {item.label}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>
            <LogoutDialog open={logoutOpen} onOpenChange={setLogoutOpen} />
        </div>
    );
}
