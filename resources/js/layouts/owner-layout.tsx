import { Link, router, usePage } from '@inertiajs/react';
import {
    BedDouble,
    Building2,
    ChartPie,
    ChevronDown,
    ClipboardList,
    CreditCard,
    UserRound,
    FileText,
    LayoutDashboard,
    LifeBuoy,
    LogOut,
    Menu,
    MessageSquare,
    MessageSquareWarning,
    PanelLeftClose,
    PanelLeftOpen,
    Receipt,
    Search,
    Users,
    Wallet,
} from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';
import { Logo } from '@/components/brand/logo';
import { NotificationBell } from '@/components/owner/notification-bell';
import { LogoutDialog } from '@/components/shared/logout-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

type NavItem = { label: string; href: string; icon: typeof LayoutDashboard; badge?: number; exact?: boolean };

function useNav(): { main: NavItem[]; secondary: NavItem[] } {
    const { ownerBadges } = usePage().props;

    return {
        main: [
            { label: 'Dashboard', href: '/pemilik', icon: LayoutDashboard, exact: true },
            { label: 'Properti', href: '/pemilik/properti', icon: Building2 },
            { label: 'Kamar', href: '/pemilik/kamar', icon: BedDouble },
            { label: 'Pengajuan', href: '/pemilik/pengajuan', icon: ClipboardList, badge: ownerBadges?.applications },
            { label: 'Pesan', href: '/pemilik/pesan', icon: MessageSquare, badge: ownerBadges?.messages },
            { label: 'Penghuni', href: '/pemilik/penghuni', icon: Users },
            { label: 'Tagihan', href: '/pemilik/tagihan', icon: Receipt },
            { label: 'Pengeluaran', href: '/pemilik/pengeluaran', icon: Wallet },
            { label: 'Keluhan', href: '/pemilik/keluhan', icon: MessageSquareWarning, badge: ownerBadges?.complaints },
            { label: 'Laporan', href: '/pemilik/laporan', icon: ChartPie },
        ],
        secondary: [
            { label: 'Pembayaran', href: '/pemilik/pembayaran', icon: CreditCard },
            { label: 'Bantuan', href: '/#bantuan', icon: LifeBuoy },
        ],
    };
}

function isActive(url: string, item: NavItem) {
    const path = url.split('?')[0];

    return item.exact ? path === item.href : path === item.href || path.startsWith(item.href + '/');
}

function NavList({ items, collapsed, onNavigate }: { items: NavItem[]; collapsed: boolean; onNavigate?: () => void }) {
    const url = usePage().url;

    return (
        <ul className="space-y-1">
            {items.map((item) => {
                const active = isActive(url, item);
                const link = (
                    <Link
                        href={item.href}
                        onClick={onNavigate}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'flex h-11 items-center gap-3 rounded-xl px-3 text-[15px] transition-colors',
                            active ? 'bg-surface-muted font-semibold text-ink' : 'text-ink-2 hover:bg-surface-muted/70 hover:text-ink',
                            collapsed && 'justify-center px-0',
                        )}
                    >
                        <item.icon className="size-5 shrink-0" strokeWidth={1.75} />
                        {!collapsed && <span className="flex-1 truncate">{item.label}</span>}
                        {!collapsed && !!item.badge && (
                            <span className="grid h-5 min-w-5 place-items-center rounded-full bg-charcoal px-1.5 text-[11px] font-semibold text-smoke tabular">{item.badge}</span>
                        )}
                        {collapsed && !!item.badge && <span className="absolute top-2 right-3 size-2 rounded-full bg-danger" />}
                    </Link>
                );

                return (
                    <li key={item.href} className="relative">
                        {collapsed ? (
                            <Tooltip>
                                <TooltipTrigger asChild>{link}</TooltipTrigger>
                                <TooltipContent side="right">{item.label}</TooltipContent>
                            </Tooltip>
                        ) : (
                            link
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

function SidebarBody({ collapsed, onNavigate }: { collapsed: boolean; onNavigate?: () => void }) {
    const { main, secondary } = useNav();
    const { auth } = usePage().props;

    return (
        <div className="flex h-full flex-col">
            <div className={cn('flex h-16 items-center', collapsed ? 'justify-center' : 'px-5')}>
                <Link href="/pemilik" aria-label="Dashboard Seatap">
                    <Logo symbolOnly={collapsed} className="[&_img]:h-[20px] [&_svg]:h-[30px]" />
                </Link>
            </div>
            <nav className="flex-1 overflow-y-auto px-3 pt-4" aria-label="Menu pemilik">
                {!collapsed && <p className="mb-2 px-3 text-[12px] font-medium text-ink-3">Menu</p>}
                <NavList items={main} collapsed={collapsed} onNavigate={onNavigate} />
                <div className="my-5 border-t border-line" />
                <NavList items={secondary} collapsed={collapsed} onNavigate={onNavigate} />
            </nav>
            <div className="p-3">
                <div className={cn('flex items-center gap-3 rounded-xl bg-surface-muted p-3', collapsed && 'justify-center p-2')}>
                    <span className="grid size-9 shrink-0 place-items-center rounded-full bg-charcoal text-sm font-semibold text-smoke">{auth.user?.first_name.charAt(0)}</span>
                    {!collapsed && (
                        <div className="min-w-0">
                            <p className="truncate text-sm font-semibold">{auth.user?.name}</p>
                            <p className="truncate text-xs text-ink-2">Pemilik kos</p>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}

export default function OwnerLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage().props;
    const [collapsed, setCollapsed] = useState(false);
    const [mobileOpen, setMobileOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [logoutOpen, setLogoutOpen] = useState(false);

    useEffect(() => {
        setCollapsed(localStorage.getItem('seatap.sidebar') === 'collapsed');
    }, []);

    const toggle = () => {
        setCollapsed((v) => {
            localStorage.setItem('seatap.sidebar', v ? 'open' : 'collapsed');

            return !v;
        });
    };

    const search = (e: React.FormEvent) => {
        e.preventDefault();

        if (query.trim()) {
            router.get(query.trim().toUpperCase().startsWith('INV') ? '/pemilik/tagihan' : '/pemilik/penghuni', { cari: query.trim(), status: 'semua' });
        }
    };

    return (
        <div className="min-h-screen bg-bg-app">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[1100] focus:rounded-lg focus:bg-charcoal focus:px-4 focus:py-2 focus:text-smoke"
            >
                Lewati ke konten
            </a>
            {/* Sidebar desktop: 256 px, bisa diciutkan menjadi 72 px */}
            <aside className={cn('fixed inset-y-0 left-0 z-30 hidden border-r border-line bg-bg transition-[width] duration-200 lg:block', collapsed ? 'w-[72px]' : 'w-64')}>
                <SidebarBody collapsed={collapsed} />
            </aside>

            <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
                <SheetContent side="left" className="w-[280px] border-0 bg-bg p-0">
                    <SheetTitle className="sr-only">Menu</SheetTitle>
                    <SidebarBody collapsed={false} onNavigate={() => setMobileOpen(false)} />
                </SheetContent>
            </Sheet>

            <div className={cn('transition-[padding] duration-200', collapsed ? 'lg:pl-[72px]' : 'lg:pl-64')}>
                <header className="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-bg/95 px-4 backdrop-blur md:px-8">
                    <button type="button" className="grid size-10 place-items-center rounded-xl hover:bg-ice lg:hidden" onClick={() => setMobileOpen(true)} aria-label="Buka menu">
                        <Menu className="size-5" />
                    </button>
                    <button
                        type="button"
                        className="hidden size-10 place-items-center rounded-xl text-ink-2 hover:bg-ice lg:grid"
                        onClick={toggle}
                        aria-label={collapsed ? 'Lebarkan menu' : 'Ciutkan menu'}
                    >
                        {collapsed ? <PanelLeftOpen className="size-5" /> : <PanelLeftClose className="size-5" />}
                    </button>
                    <form onSubmit={search} className="relative max-w-sm flex-1" role="search">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-3" />
                        <input
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Cari penghuni, kamar, nomor tagihan…"
                            aria-label="Cari penghuni, kamar, atau nomor tagihan"
                            className="h-10 w-full rounded-xl border border-line bg-surface pr-3 pl-9 text-sm outline-none placeholder:text-ink-3 focus:border-charcoal"
                        />
                    </form>
                    <div className="ml-auto flex items-center gap-1">
                        <NotificationBell />
                        <DropdownMenu>
                            <DropdownMenuTrigger className="flex h-10 items-center gap-2 rounded-xl px-2 hover:bg-ice">
                                <span className="grid size-8 place-items-center rounded-full bg-charcoal text-sm font-semibold text-smoke">{auth.user?.first_name.charAt(0)}</span>
                                <span className="hidden text-sm font-semibold sm:inline">{auth.user?.first_name}</span>
                                <ChevronDown className="size-4 text-ink-2" />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56 rounded-xl">
                                <DropdownMenuLabel>
                                    <p className="font-semibold">{auth.user?.name}</p>
                                    <p className="text-xs font-normal text-ink-2">{auth.user?.email ?? auth.user?.phone}</p>
                                </DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem asChild>
                                    <Link href="/pemilik/akun">
                                        <UserRound className="size-4" /> Akun & privasi
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <Link href="/pemilik/pembayaran">
                                        <CreditCard className="size-4" /> Pembayaran online
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <Link href="/">
                                        <FileText className="size-4" /> Lihat situs publik
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem onSelect={() => setLogoutOpen(true)}>
                                    <LogOut className="size-4" /> Keluar
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </header>
                <main id="konten" tabIndex={-1} className="mx-auto max-w-[1440px] px-4 py-6 outline-none md:px-8 md:py-8">
                    {children}
                </main>
            </div>
            <LogoutDialog open={logoutOpen} onOpenChange={setLogoutOpen} />
        </div>
    );
}
