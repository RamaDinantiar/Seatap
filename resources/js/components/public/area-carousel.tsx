import { Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';
import { responsive } from '@/lib/image';

type Area = { slug: string; name: string; full_name: string; image: string; count: number };

/**
 * Deretan kartu "Destinasi Favorit" yang digeser horizontal: tombol panah, geser trackpad/sentuh,
 * dan seret dengan mouse. Kartu pertama sejajar dengan lebar konten (1150px).
 */
export function AreaCarousel({ areas }: { areas: Area[] }) {
    const trackRef = useRef<HTMLDivElement>(null);
    const [edges, setEdges] = useState({ start: true, end: false });
    const [progress, setProgress] = useState(0);
    const drag = useRef({ active: false, moved: false, x: 0, left: 0 });

    const measure = useCallback(() => {
        const el = trackRef.current;

        if (!el) return;

        const max = el.scrollWidth - el.clientWidth;
        setEdges({ start: el.scrollLeft <= 4, end: el.scrollLeft >= max - 4 });
        setProgress(max > 0 ? el.scrollLeft / max : 1);
    }, []);

    useEffect(() => {
        measure();
        window.addEventListener('resize', measure);

        return () => window.removeEventListener('resize', measure);
    }, [measure]);

    // Geser kira-kira selebar layar (dibulatkan ke kelipatan kartu oleh scroll-snap).
    const scrollByPage = (direction: 1 | -1) => {
        const el = trackRef.current;

        if (el) el.scrollBy({ left: direction * Math.max(el.clientWidth * 0.8, 240), behavior: 'smooth' });
    };

    // Seret dengan mouse (sentuh & trackpad sudah ditangani browser).
    const onPointerDown = (e: React.PointerEvent) => {
        const el = trackRef.current;

        if (e.pointerType !== 'mouse' || !el) return;

        drag.current = { active: true, moved: false, x: e.clientX, left: el.scrollLeft };
    };
    const onPointerMove = (e: React.PointerEvent) => {
        const el = trackRef.current;

        if (!drag.current.active || !el) return;

        const dx = e.clientX - drag.current.x;

        if (!drag.current.moved && Math.abs(dx) > 5) {
            drag.current.moved = true;
            el.setPointerCapture(e.pointerId);
            el.dataset.dragging = 'true';
        }

        if (drag.current.moved) el.scrollLeft = drag.current.left - dx;
    };
    const endDrag = () => {
        const el = trackRef.current;
        drag.current.active = false;

        if (el) delete el.dataset.dragging;
    };
    // Klik setelah menyeret tidak membuka kartu.
    const onClickCapture = (e: React.MouseEvent) => {
        if (drag.current.moved) {
            e.preventDefault();
            e.stopPropagation();
            drag.current.moved = false;
        }
    };

    return (
        <div className="relative mt-10">
            <div className="container-page mx-auto mb-5 flex max-w-[1150px] items-center justify-between gap-4 md:px-0">
                <p className="text-sm font-medium text-ink-2">{areas.length} kawasan kampus & perkantoran</p>
                <div className="flex gap-2">
                    {(
                        [
                            [-1, ArrowLeft, 'Lokasi sebelumnya', edges.start],
                            [1, ArrowRight, 'Lokasi berikutnya', edges.end],
                        ] as const
                    ).map(([dir, Icon, label, disabled]) => (
                        <button
                            key={dir}
                            type="button"
                            onClick={() => scrollByPage(dir)}
                            disabled={disabled}
                            aria-label={label}
                            aria-controls="area-track"
                            className="grid size-11 place-items-center rounded-full border border-charcoal text-ink transition-[background-color,color,opacity,scale] duration-300 hover:bg-charcoal hover:text-smoke active:scale-95 disabled:pointer-events-none disabled:opacity-30"
                        >
                            <Icon className="size-4" />
                        </button>
                    ))}
                </div>
            </div>

            <div className="relative">
                <div
                    ref={trackRef}
                    id="area-track"
                    // Bisa digulir dengan keyboard (panah kiri/kanan) setelah difokuskan.
                    tabIndex={0}
                    role="region"
                    aria-label="Daftar kawasan"
                    data-reveal="right"
                    data-reveal-stagger
                    onScroll={measure}
                    onPointerDown={onPointerDown}
                    onPointerMove={onPointerMove}
                    onPointerUp={endDrag}
                    onPointerCancel={endDrag}
                    onClickCapture={onClickCapture}
                    className="scrollbar-none flex snap-x snap-mandatory [scroll-padding-inline:1rem] gap-4 overflow-x-auto overscroll-x-contain px-4 pt-2 pb-4 data-[dragging=true]:cursor-grabbing data-[dragging=true]:snap-none data-[dragging=true]:select-none md:cursor-grab md:[scroll-padding-inline:max(2rem,calc((100%-1150px)/2))] md:px-[max(2rem,calc((100%-1150px)/2))]"
                >
                    {areas.map((area) => (
                        <Link
                            key={area.slug}
                            href={`/area/${area.slug}`}
                            draggable={false}
                            className="group relative aspect-[223/276] w-[200px] shrink-0 snap-start overflow-hidden rounded-xl bg-ice transition-[translate] duration-500 ease-[cubic-bezier(0.2,0,0,1)] hover:-translate-y-1.5 md:w-[223px]"
                        >
                            <img
                                {...responsive(area.image, '200px')}
                                alt={`Kawasan ${area.full_name}`}
                                loading="lazy"
                                draggable={false}
                                className="size-full object-cover transition-[scale] duration-700 ease-[cubic-bezier(0.2,0,0,1)] group-hover:scale-[1.08]"
                            />
                            <div className="absolute inset-x-3 bottom-3 flex items-center justify-between gap-2 rounded-lg bg-smoke px-3 py-2.5 transition-colors group-hover:bg-charcoal group-hover:text-smoke">
                                <div className="min-w-0 text-left">
                                    <p className="text-sm font-medium">{area.count > 0 ? `${area.count} kos tersedia` : 'Segera hadir'}</p>
                                    <p className="truncate text-lg leading-tight font-semibold md:text-xl">{area.name}</p>
                                </div>
                                <ArrowRight className="size-4 shrink-0 transition-[translate] duration-300 group-hover:translate-x-1" />
                            </div>
                        </Link>
                    ))}
                </div>
                {/* Pudar di tepi menandakan masih ada kartu di arah itu. */}
                <div
                    aria-hidden="true"
                    className={cn(
                        'pointer-events-none absolute inset-y-0 left-0 w-10 bg-gradient-to-r from-smoke to-transparent transition-opacity duration-300 md:w-20',
                        edges.start && 'opacity-0',
                    )}
                />
                <div
                    aria-hidden="true"
                    className={cn(
                        'pointer-events-none absolute inset-y-0 right-0 w-10 bg-gradient-to-l from-smoke to-transparent transition-opacity duration-300 md:w-20',
                        edges.end && 'opacity-0',
                    )}
                />
            </div>

            <div className="container-page mx-auto mt-3 max-w-[1150px] md:px-0">
                <div className="h-[3px] overflow-hidden rounded-full bg-ice" aria-hidden="true">
                    <div className="h-full origin-left rounded-full bg-charcoal transition-[scale] duration-150" style={{ scale: `${Math.max(progress, 0.08)} 1` }} />
                </div>
            </div>
        </div>
    );
}
