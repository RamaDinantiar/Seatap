import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Ban, Flag, MessageCircle, Send } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { EmptyState } from '@/components/shared/empty-state';
import { Field } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { NativeSelect, Textarea } from '@/components/ui/input';
import { relative } from '@/lib/format';
import { cn } from '@/lib/utils';

export type ChatListItem = {
    id: string;
    property: string;
    property_slug: string;
    with: string;
    last: { body: string; mine: boolean; at: string } | null;
    unread: number;
    blocked: boolean;
};

export type ChatThread = {
    id: string;
    property: string;
    property_slug: string;
    with: string;
    blocked: boolean;
    messages: { id: string; mine: boolean; body: string; at: string; reported: boolean }[];
};

export type ReportReasons = Record<string, string>;

const POLL_MS = 5000;
const MAX = 1000;

function clock(iso: string) {
    const d = new Date(iso);

    return `${String(d.getHours()).padStart(2, '0')}.${String(d.getMinutes()).padStart(2, '0')}`;
}

/**
 * Kotak masuk chat: daftar percakapan + isi percakapan. Dipakai penyewa dan pemilik.
 * Pesan baru diambil tiap 5 detik selama tab terbuka (polling ringan, tanpa server WebSocket).
 */
export function ChatInbox({
    conversations,
    active,
    basePath,
    emptyText,
    reportReasons,
}: {
    conversations: ChatListItem[];
    active: ChatThread | null;
    basePath: string;
    emptyText: string;
    /** Diisi hanya untuk pemilik: menampilkan tombol blokir dan laporkan. */
    reportReasons?: ReportReasons;
}) {
    useEffect(() => {
        const timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                router.reload({ only: ['conversations', 'active'], preserveScroll: true, preserveState: true } as Parameters<typeof router.reload>[0]);
            }
        }, POLL_MS);

        return () => window.clearInterval(timer);
    }, []);

    return (
        <div className="grid overflow-hidden rounded-2xl border border-line bg-surface md:h-[calc(100dvh-15rem)] md:min-h-[20rem] md:grid-cols-[320px_1fr]">
            <aside className={cn('border-line md:border-r', active && 'hidden md:block')} aria-label="Daftar percakapan">
                {conversations.length === 0 ? (
                    <EmptyState icon={<MessageCircle />} title="Belum ada pesan">
                        {emptyText}
                    </EmptyState>
                ) : (
                    <ul className="divide-y divide-line">
                        {conversations.map((c) => (
                            <li key={c.id}>
                                <Link
                                    href={`${basePath}/${c.id}`}
                                    preserveScroll
                                    aria-current={active?.id === c.id ? 'page' : undefined}
                                    className={cn('block px-4 py-3.5 hover:bg-ice', active?.id === c.id && 'bg-surface-muted')}
                                >
                                    <div className="flex items-baseline justify-between gap-2">
                                        <p className={cn('truncate text-[15px]', c.unread ? 'font-semibold' : 'font-medium')}>
                                            {c.with}
                                            {c.blocked && (
                                                <span className="ml-2 rounded-full bg-danger-bg px-2 py-0.5 align-middle text-[11px] font-semibold text-danger">Diblokir</span>
                                            )}
                                        </p>
                                        {c.last && <span className="shrink-0 text-xs text-ink-3">{relative(c.last.at)}</span>}
                                    </div>
                                    <p className="truncate text-[13px] text-ink-2">{c.property}</p>
                                    <div className="mt-1 flex items-center justify-between gap-2">
                                        <p className={cn('truncate text-[13px]', c.unread ? 'text-ink' : 'text-ink-3')}>
                                            {c.last?.mine && 'Anda: '}
                                            {c.last?.body}
                                        </p>
                                        {c.unread > 0 && (
                                            <span
                                                className="grid h-5 min-w-5 shrink-0 place-items-center rounded-full bg-charcoal px-1.5 text-[11px] font-semibold text-smoke tabular"
                                                aria-label={`${c.unread} pesan belum dibaca`}
                                            >
                                                {c.unread}
                                            </span>
                                        )}
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </aside>

            <section className={cn('min-w-0', !active && 'hidden md:block')}>
                {active ? (
                    <Thread key={active.id} thread={active} basePath={basePath} reportReasons={reportReasons} />
                ) : (
                    <EmptyState icon={<MessageCircle />} className="h-full" title="Pilih percakapan">
                        Pilih salah satu percakapan di samping untuk membaca dan membalas pesan.
                    </EmptyState>
                )}
            </section>
        </div>
    );
}

function Thread({ thread, basePath, reportReasons }: { thread: ChatThread; basePath: string; reportReasons?: ReportReasons }) {
    const form = useForm({ body: '' });
    const logRef = useRef<HTMLDivElement>(null);
    const last = thread.messages[thread.messages.length - 1]?.id;
    const isOwner = !!reportReasons;
    const [blocking, setBlocking] = useState(false);
    const [reporting, setReporting] = useState<ChatThread['messages'][number] | null>(null);

    useEffect(() => {
        // Hanya daftar pesan yang digulir ke pesan terbaru (scrollIntoView ikut menggulir seluruh halaman, mis. di HP landscape).
        if (logRef.current) {
            logRef.current.scrollTop = logRef.current.scrollHeight;
        }
    }, [last]);

    const send = () => {
        if (!form.data.body.trim() || form.processing) {
            return;
        }

        form.post(`${basePath}/${thread.id}`, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const unblock = () => router.delete(`${basePath}/${thread.id}/blokir`, { preserveScroll: true });

    return (
        <div className="flex h-[calc(100dvh-19rem)] min-h-[22rem] flex-col md:h-full">
            <header className="flex items-center gap-3 border-b border-line px-4 py-3">
                <Link href={basePath} className="grid size-9 place-items-center rounded-lg hover:bg-ice md:hidden" aria-label="Kembali ke daftar pesan">
                    <ArrowLeft className="size-5" />
                </Link>
                <div className="min-w-0 flex-1">
                    <p className="truncate font-semibold">{thread.with}</p>
                    <Link href={`/kos/${thread.property_slug}`} className="-my-1.5 block truncate py-1.5 text-[13px] text-ink-2 underline-offset-2 hover:underline">
                        {thread.property}
                    </Link>
                </div>
                {isOwner && !thread.blocked && (
                    <Button type="button" variant="ghost" size="sm" onClick={() => setBlocking(true)}>
                        <Ban /> Blokir
                    </Button>
                )}
            </header>

            <div className="flex-1 space-y-2 overflow-y-auto bg-bg-app px-4 py-4" ref={logRef} role="log" aria-live="polite" aria-label="Isi percakapan">
                {thread.messages.map((m) => (
                    <div key={m.id} className={cn('flex flex-col', m.mine ? 'items-end' : 'items-start')}>
                        <div
                            className={cn(
                                'max-w-[85%] rounded-2xl px-3.5 py-2 text-[15px] sm:max-w-[70%]',
                                m.mine ? 'rounded-br-md bg-charcoal text-smoke' : 'rounded-bl-md bg-surface',
                            )}
                        >
                            <p className="break-words whitespace-pre-wrap">{m.body}</p>
                            <p className={cn('mt-0.5 text-right text-[11px]', m.mine ? 'text-smoke/70' : 'text-ink-3')}>{clock(m.at)}</p>
                        </div>
                        {isOwner &&
                            !m.mine &&
                            (m.reported ? (
                                <span className="mt-1 ml-1 text-[12px] text-ink-3">Sudah dilaporkan</span>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => setReporting(m)}
                                    className="mt-1 ml-1 inline-flex items-center gap-1 rounded text-[12px] text-ink-3 hover:text-danger focus-visible:text-danger"
                                >
                                    <Flag className="size-3" /> Laporkan
                                </button>
                            ))}
                    </div>
                ))}
            </div>

            {thread.blocked ? (
                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-ice p-4 text-[14px]">
                    <p className="text-ink-2">
                        {isOwner ? `Anda memblokir ${thread.with}. Ia tidak bisa mengirim pesan baru.` : 'Percakapan ini tidak dapat menerima pesan baru.'}
                    </p>
                    {isOwner && (
                        <Button type="button" variant="outline" size="sm" onClick={unblock}>
                            Buka blokir
                        </Button>
                    )}
                </div>
            ) : (
                <form
                    className="border-t border-line p-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        send();
                    }}
                >
                    <div className="flex items-end gap-2">
                        <label htmlFor="chat-body" className="sr-only">
                            Tulis pesan
                        </label>
                        <Textarea
                            id="chat-body"
                            rows={1}
                            maxLength={MAX}
                            value={form.data.body}
                            onChange={(e) => form.setData('body', e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' && !e.shiftKey) {
                                    e.preventDefault();
                                    send();
                                }
                            }}
                            placeholder="Tulis pesan…"
                            aria-invalid={!!form.errors.body}
                            className="max-h-32 min-h-11 resize-none py-2.5"
                        />
                        <Button type="submit" size="lg" disabled={form.processing || !form.data.body.trim()} aria-label="Kirim pesan">
                            <Send />
                        </Button>
                    </div>
                    {form.errors.body && <p className="mt-1.5 text-[13px] text-danger">{form.errors.body}</p>}
                    <p className="mt-1.5 hidden text-[12px] text-ink-3 md:block">Enter untuk kirim, Shift+Enter untuk baris baru.</p>
                </form>
            )}

            {isOwner && (
                <>
                    <BlockDialog open={blocking} onClose={() => setBlocking(false)} name={thread.with} url={`${basePath}/${thread.id}/blokir`} />
                    <ReportDialog message={reporting} onClose={() => setReporting(null)} url={`${basePath}/${thread.id}/laporan`} reasons={reportReasons} />
                </>
            )}
        </div>
    );
}

function BlockDialog({ open, onClose, name, url }: { open: boolean; onClose: () => void; name: string; url: string }) {
    const [busy, setBusy] = useState(false);

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Blokir {name}?</DialogTitle>
                <DialogDescription>
                    {name} tidak bisa lagi mengirim pesan ke Anda, di semua kos Anda. Pengajuan sewa dan tagihannya tidak berubah, dan Anda bisa membuka blokir kapan saja.
                </DialogDescription>
                <div className="mt-2 flex justify-end gap-2">
                    <Button type="button" variant="outline" onClick={onClose}>
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={busy}
                        onClick={() => router.post(url, {}, { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false), onSuccess: onClose })}
                    >
                        Blokir
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}

function ReportDialog({ message, onClose, url, reasons }: { message: ChatThread['messages'][number] | null; onClose: () => void; url: string; reasons: ReportReasons }) {
    return (
        <Dialog open={!!message} onOpenChange={(o) => !o && onClose()}>
            <DialogContent>{message && <ReportForm key={message.id} message={message} onClose={onClose} url={url} reasons={reasons} />}</DialogContent>
        </Dialog>
    );
}

function ReportForm({ message, onClose, url, reasons }: { message: ChatThread['messages'][number]; onClose: () => void; url: string; reasons: ReportReasons }) {
    // Satu formulir per pesan (key = id pesan), jadi message_id cukup diisi sekali di awal.
    const form = useForm({ message_id: message.id, reason: '', note: '', block: false });

    return (
        <>
            <DialogTitle className="font-display text-xl font-semibold">Laporkan pesan</DialogTitle>
            <DialogDescription>Tim Seatap akan menerima pesan ini beserta 5 pesan sebelumnya untuk ditinjau. Penyewa tidak diberi tahu.</DialogDescription>
            <blockquote className="max-h-24 overflow-y-auto rounded-xl bg-ice px-3.5 py-2.5 text-[14px] break-words whitespace-pre-wrap text-ink-2">{message.body}</blockquote>
            <form
                className="grid gap-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(url, { preserveScroll: true, onSuccess: onClose });
                }}
            >
                <Field label="Alasan" error={form.errors.reason ?? form.errors.message_id}>
                    <NativeSelect value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)}>
                        <option value="">Pilih alasan…</option>
                        {Object.entries(reasons).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
                <Field label="Catatan (opsional)" error={form.errors.note}>
                    <Textarea value={form.data.note} maxLength={500} onChange={(e) => form.setData('note', e.target.value)} className="min-h-20" />
                </Field>
                <label className="flex items-center gap-3 text-[15px]">
                    <input type="checkbox" className="size-5 accent-charcoal" checked={form.data.block} onChange={(e) => form.setData('block', e.target.checked)} />
                    Blokir penyewa ini juga
                </label>
                <div className="flex justify-end gap-2">
                    <Button type="button" variant="outline" onClick={onClose}>
                        Batal
                    </Button>
                    <Button type="submit" variant="destructive" disabled={form.processing || !form.data.reason}>
                        Kirim laporan
                    </Button>
                </div>
            </form>
        </>
    );
}
