import { Head, useForm } from '@inertiajs/react';
import { LayoutGrid, List } from 'lucide-react';
import { useState } from 'react';
import { PhotoGallery, PhotoPicker, photoError } from '@/components/complaints/photos';
import { PropertyFilter } from '@/components/owner/filters';
import { Field } from '@/components/shared/field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Timeline } from '@/components/shared/timeline';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/input';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { relative } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Complaint, PropertyOption } from '@/types';

const COLUMNS = [
    ['menunggu', 'Menunggu'],
    ['diproses', 'Diproses'],
    ['selesai', 'Selesai'],
] as const;

/** Keluhan: papan (Menunggu · Diproses · Selesai) dan daftar (PRD CMP-02, UI/UX Brief 6.8). */
export default function OwnerComplaints({ filters, properties, complaints }: { filters: { properti: string | null }; properties: PropertyOption[]; complaints: Complaint[] }) {
    const [view, setView] = useState<'board' | 'list'>('board');
    const [selectedId, setSelectedId] = useState<string | null>(null);
    const selected = complaints.find((c) => c.id === selectedId) ?? null;

    return (
        <>
            <Head title="Keluhan" />
            <PageHeader
                title="Keluhan"
                description="Tanggapi keluhan penghuni dan perbarui statusnya sampai selesai."
                actions={
                    <>
                        <PropertyFilter properties={properties} value={filters.properti} />
                        <div className="flex rounded-xl bg-surface p-1">
                            <button
                                onClick={() => setView('board')}
                                className={cn('flex h-8 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold', view === 'board' ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                            >
                                <LayoutGrid className="size-4" /> Papan
                            </button>
                            <button
                                onClick={() => setView('list')}
                                className={cn('flex h-8 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold', view === 'list' ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                            >
                                <List className="size-4" /> Daftar
                            </button>
                        </div>
                    </>
                }
            />
            {view === 'board' ? (
                <div className="grid gap-4 lg:grid-cols-3">
                    {COLUMNS.map(([status, label]) => {
                        const items = complaints.filter((c) => c.status.value === status);

                        return (
                            <section key={status} className="rounded-2xl bg-surface-muted p-3" aria-label={label}>
                                <h2 className="flex items-center justify-between px-2 py-2 text-[15px] font-semibold">
                                    {label} <span className="rounded-full bg-surface px-2 text-sm tabular">{items.length}</span>
                                </h2>
                                <div className="grid gap-2">
                                    {items.map((c) => (
                                        <ComplaintCard key={c.id} complaint={c} onClick={() => setSelectedId(c.id)} />
                                    ))}
                                    {items.length === 0 && <p className="px-2 py-6 text-center text-sm text-ink-2">Kosong</p>}
                                </div>
                            </section>
                        );
                    })}
                </div>
            ) : (
                <div className="grid gap-2">
                    {complaints.map((c) => (
                        <ComplaintCard key={c.id} complaint={c} onClick={() => setSelectedId(c.id)} showStatus />
                    ))}
                </div>
            )}
            <ComplaintPanel complaint={selected} onClose={() => setSelectedId(null)} />
        </>
    );
}

function ComplaintCard({ complaint: c, onClick, showStatus }: { complaint: Complaint; onClick: () => void; showStatus?: boolean }) {
    return (
        <button onClick={onClick} className="w-full rounded-xl bg-surface p-4 text-left transition-shadow hover:shadow-float">
            <div className="flex items-start justify-between gap-2">
                <p className="font-semibold">{c.title}</p>
                {showStatus && <StatusBadge status={c.status} />}
            </div>
            <p className="mt-1 text-[13px] text-ink-2">
                {c.category.label} · Kamar {c.room} · {c.tenant}
            </p>
            <p className="mt-2 text-[12px] text-ink-3">
                {c.property} · {relative(c.created_at)}
            </p>
        </button>
    );
}

function ComplaintPanel({ complaint, onClose }: { complaint: Complaint | null; onClose: () => void }) {
    const form = useForm<{ status: string; message: string; photos: File[] }>({ status: '', message: '', photos: [] });

    return (
        <Sheet open={!!complaint} onOpenChange={(o) => !o && onClose()}>
            <SheetContent side="right" className="gap-0 border-0 bg-surface p-0 sm:max-w-lg">
                {complaint && (
                    <>
                        <div className="border-b border-line px-6 py-5">
                            <p className="text-[13px] text-ink-2">
                                {complaint.number} · {complaint.category.label} · Kamar {complaint.room} · {complaint.tenant}
                            </p>
                            <div className="mt-1 flex items-center gap-3">
                                <SheetTitle className="font-display text-xl font-semibold">{complaint.title}</SheetTitle>
                                <StatusBadge status={complaint.status} />
                            </div>
                        </div>
                        <div className="grid gap-6 overflow-y-auto px-6 py-6">
                            <div>
                                <p className="text-[15px] leading-relaxed">{complaint.description}</p>
                                <PhotoGallery photos={complaint.photos} className="mt-3" />
                            </div>
                            <Timeline updates={complaint.updates} />
                            {complaint.status.value !== 'selesai' && (
                                <form
                                    className="grid gap-3 rounded-xl bg-ice p-4"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        form.post(`/pemilik/keluhan/${complaint.id}/status`, { forceFormData: true, preserveScroll: true, onSuccess: () => form.reset() });
                                    }}
                                >
                                    <Field label="Tanggapan" error={form.errors.message}>
                                        <Textarea
                                            className="min-h-20 bg-surface"
                                            value={form.data.message}
                                            onChange={(e) => form.setData('message', e.target.value)}
                                            placeholder="cth: Teknisi datang besok pukul 10.00."
                                        />
                                    </Field>
                                    <Field label="Foto (opsional)" hint="cth: foto setelah diperbaiki. Maks. 3 foto.">
                                        <PhotoPicker
                                            files={form.data.photos}
                                            onChange={(files) => form.setData('photos', files)}
                                            error={photoError(form.errors as Record<string, string>)}
                                        />
                                    </Field>
                                    <Field label="Ubah status">
                                        <div className="flex flex-wrap gap-2">
                                            {[
                                                ['', 'Tetap'],
                                                ['diproses', 'Diproses'],
                                                ['selesai', 'Selesai'],
                                            ].map(([v, l]) => (
                                                <button
                                                    type="button"
                                                    key={v}
                                                    onClick={() => form.setData('status', v)}
                                                    className={cn(
                                                        'h-9 rounded-full border px-4 text-sm font-semibold',
                                                        form.data.status === v ? 'border-charcoal bg-charcoal text-smoke' : 'border-line bg-surface',
                                                    )}
                                                >
                                                    {l}
                                                </button>
                                            ))}
                                        </div>
                                    </Field>
                                    <Button type="submit" loading={form.processing} className="justify-self-end">
                                        Kirim tanggapan
                                    </Button>
                                </form>
                            )}
                        </div>
                    </>
                )}
            </SheetContent>
        </Sheet>
    );
}
