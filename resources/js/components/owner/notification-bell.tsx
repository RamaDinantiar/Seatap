import { Link, router, usePage } from '@inertiajs/react';
import { Bell, CalendarClock, ClipboardList, MessageSquareWarning, Wallet } from 'lucide-react';
import type { ReactNode } from 'react';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { relative } from '@/lib/format';
import { cn } from '@/lib/utils';

export type OwnerNotification = { id: string; kind: string; title: string; body: string; read: boolean; created_at: string };

const ICON: Record<string, ReactNode> = {
    pengajuan: <ClipboardList className="size-4" />,
    keluhan: <MessageSquareWarning className="size-4" />,
    pembayaran: <Wallet className="size-4" />,
    sewa: <CalendarClock className="size-4" />,
};

/** Lonceng notifikasi pemilik (PRD 7.13 kolom "Di aplikasi"). */
export function NotificationBell() {
    const data = usePage().props.notifications;
    const unread = data?.unread ?? 0;
    const items = data?.items ?? [];

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="relative grid size-10 place-items-center rounded-xl text-ink-2 hover:bg-ice"
                aria-label={unread ? `Notifikasi, ${unread} belum dibaca` : 'Notifikasi'}
            >
                <Bell className="size-5" strokeWidth={1.75} />
                {unread > 0 && (
                    <span className="absolute top-1.5 right-1.5 grid h-4 min-w-4 place-items-center rounded-full bg-danger px-1 text-[10px] leading-none font-semibold text-white tabular">
                        {unread > 9 ? '9+' : unread}
                    </span>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-[min(92vw,380px)] rounded-xl p-0">
                <DropdownMenuLabel className="flex items-center justify-between px-4 py-3">
                    <span className="text-sm font-semibold">Notifikasi</span>
                    {unread > 0 && (
                        <button
                            type="button"
                            className="text-[13px] font-medium text-ink-2 hover:text-ink"
                            onClick={() => router.post('/pemilik/notifikasi/baca-semua', {}, { preserveScroll: true, preserveState: true })}
                        >
                            Tandai semua dibaca
                        </button>
                    )}
                </DropdownMenuLabel>
                <DropdownMenuSeparator className="m-0" />
                {items.length === 0 ? (
                    <p className="px-4 py-8 text-center text-sm text-ink-2">Belum ada notifikasi.</p>
                ) : (
                    <div className="max-h-[420px] overflow-y-auto py-1">
                        {items.map((n) => (
                            <DropdownMenuItem key={n.id} asChild className="rounded-none px-4 py-3">
                                <Link href={`/pemilik/notifikasi/${n.id}`} className={cn('flex items-start gap-3', !n.read && 'bg-ice/60')}>
                                    <span className="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full bg-ice text-ink">
                                        {ICON[n.kind] ?? <Bell className="size-4" />}
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-start gap-2">
                                            <span className={cn('flex-1 text-sm', n.read ? 'font-medium' : 'font-semibold')}>{n.title}</span>
                                            {!n.read && <span className="mt-1.5 size-2 shrink-0 rounded-full bg-danger" aria-label="Belum dibaca" />}
                                        </span>
                                        <span className="mt-0.5 block text-[13px] leading-snug text-ink-2">{n.body}</span>
                                        <span className="mt-1 block text-[12px] text-ink-3">{relative(n.created_at)}</span>
                                    </span>
                                </Link>
                            </DropdownMenuItem>
                        ))}
                    </div>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
