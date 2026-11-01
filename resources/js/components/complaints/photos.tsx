import { ImagePlus, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { cn } from '@/lib/utils';

export type ComplaintPhoto = { id: string; url: string };

/** Pilih hingga `max` foto dengan pratinjau; file dikirim lewat form (PRD CMP-01 KP1: maks. 3 foto, 5 MB). */
export function PhotoPicker({ files, onChange, max = 3, error }: { files: File[]; onChange: (files: File[]) => void; max?: number; error?: string }) {
    const previews = useMemo(() => files.map((f) => URL.createObjectURL(f)), [files]);
    useEffect(() => () => previews.forEach((u) => URL.revokeObjectURL(u)), [previews]);

    return (
        <div>
            <div className="flex flex-wrap gap-2">
                {previews.map((url, i) => (
                    <div key={url} className="relative size-20 overflow-hidden rounded-xl bg-ice">
                        <img src={url} alt={`Foto ${i + 1}`} className="size-full object-cover" />
                        <button
                            type="button"
                            aria-label={`Hapus foto ${i + 1}`}
                            onClick={() => onChange(files.filter((_, j) => j !== i))}
                            className="absolute top-1 right-1 grid size-6 place-items-center rounded-full bg-charcoal/80 text-smoke"
                        >
                            <X className="size-3.5" />
                        </button>
                    </div>
                ))}
                {files.length < max && (
                    <label className="grid size-20 cursor-pointer place-items-center rounded-xl border border-dashed border-line-strong text-ink-2 hover:bg-ice">
                        <span className="grid place-items-center gap-0.5 text-[12px]">
                            <ImagePlus className="size-5" /> Foto
                        </span>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            className="sr-only"
                            onChange={(e) => {
                                onChange([...files, ...Array.from(e.target.files ?? [])].slice(0, max));
                                e.target.value = '';
                            }}
                        />
                    </label>
                )}
            </div>
            {error && (
                <p className="mt-2 text-sm text-danger" role="alert">
                    {error}
                </p>
            )}
        </div>
    );
}

/** Galeri foto keluhan; ketuk untuk memperbesar. URL bertanda tangan berlaku 10 menit (muat ulang halaman bila kedaluwarsa). */
export function PhotoGallery({ photos, className }: { photos: ComplaintPhoto[]; className?: string }) {
    const [open, setOpen] = useState<string | null>(null);

    if (photos.length === 0) {
        return null;
    }

    return (
        <>
            <ul className={cn('flex flex-wrap gap-2', className)}>
                {photos.map((p, i) => (
                    <li key={p.id}>
                        <button type="button" onClick={() => setOpen(p.url)} className="block size-24 overflow-hidden rounded-xl bg-ice" aria-label={`Lihat foto ${i + 1}`}>
                            <img src={p.url} alt={`Foto keluhan ${i + 1}`} loading="lazy" className="size-full object-cover" />
                        </button>
                    </li>
                ))}
            </ul>
            {open && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Foto keluhan"
                    className="fixed inset-0 z-50 grid place-items-center bg-charcoal/85 p-4"
                    onClick={() => setOpen(null)}
                >
                    <img src={open} alt="Foto keluhan" className="max-h-full max-w-full rounded-xl object-contain" />
                    <button
                        type="button"
                        aria-label="Tutup"
                        className="absolute top-4 right-4 grid size-10 place-items-center rounded-full bg-smoke text-ink"
                        onClick={() => setOpen(null)}
                    >
                        <X className="size-5" />
                    </button>
                </div>
            )}
        </>
    );
}

/** Ambil pesan error pertama untuk `photos` atau `photos.N`. */
export function photoError(errors: Record<string, string | undefined>): string | undefined {
    return Object.entries(errors).find(([k]) => k === 'photos' || k.startsWith('photos.'))?.[1];
}
