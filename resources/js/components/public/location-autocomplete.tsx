import { router } from '@inertiajs/react';
import { Building2, Clock, GraduationCap, House, MapPin, Route, TrainFront } from 'lucide-react';
import { useEffect, useId, useLayoutEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { getRecentLocations, type LocationPick, saveRecentLocation } from '@/lib/recent-locations';
import { cn } from '@/lib/utils';

type Suggestions = {
    areas: { slug: string; label: string; sub: string; type: string }[];
    places: { label: string; sub: string; lat: number; lng: number; kind: string }[];
    properties: { slug: string; label: string; sub: string }[];
};

type Item = { key: string; group: string; label: string; sub?: string; icon: typeof MapPin; run: () => void };

const KIND_ICON: Record<string, typeof MapPin> = { stasiun: TrainFront, jalan: Route, kampus: GraduationCap, mal: Building2, kota: Building2 };

/** Posisi daftar saran (fixed). Membuka ke atas bila ruang di bawah sempit, mis. kolom hero dekat tepi bawah layar. */
function listStyle(rect: DOMRect): React.CSSProperties {
    const below = window.innerHeight - rect.bottom - 16;
    const above = rect.top - 16;
    const width = Math.max(rect.width, 320);

    return below < 240 && above > below
        ? { position: 'fixed', bottom: window.innerHeight - rect.top + 12, left: rect.left, width, maxHeight: Math.min(360, above - 12) }
        : { position: 'fixed', top: rect.bottom + 12, left: rect.left, width, maxHeight: Math.max(160, Math.min(360, below - 12)) };
}

/**
 * Kolom lokasi dengan saran bergrup: pencarian terakhir, kampus/kawasan Seatap, lokasi umum Indonesia (OpenStreetMap),
 * dan nama kos. Memilih saran memanggil `onPick` (atau membuka halaman kos); mengetik bebas lalu menekan Cari tetap bisa,
 * karena server akan mencari lokasinya sendiri.
 */
export function LocationAutocomplete({
    value,
    onChange,
    onPick,
    className,
    listClassName,
    ...props
}: Omit<React.ComponentProps<'input'>, 'value' | 'onChange' | 'list'> & {
    value: string;
    onChange: (value: string) => void;
    onPick: (pick: LocationPick) => void;
    listClassName?: string;
}) {
    const listId = useId();
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);
    const [data, setData] = useState<Suggestions | null>(null);
    const [loading, setLoading] = useState(false);
    const [recent, setRecent] = useState<LocationPick[]>([]);
    const seq = useRef(0);
    const inputRef = useRef<HTMLInputElement>(null);
    // Daftar dirender di body (fixed) supaya tidak terpotong section dengan overflow-hidden, mis. hero.
    const [rect, setRect] = useState<DOMRect | null>(null);

    const query = value.trim();

    useEffect(() => {
        if (query.length < 2) {
            setData(null);
            setLoading(false);

            return;
        }

        const id = ++seq.current;
        const controller = new AbortController();
        setLoading(true);

        const timer = window.setTimeout(() => {
            fetch(`/lokasi/saran?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' }, signal: controller.signal })
                .then((r) => (r.ok ? (r.json() as Promise<Suggestions>) : Promise.reject(new Error(String(r.status)))))
                .then((json) => id === seq.current && setData(json))
                .catch(() => id === seq.current && setData({ areas: [], places: [], properties: [] }))
                .finally(() => id === seq.current && setLoading(false));
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query]);

    const choose = (pick: LocationPick) => {
        saveRecentLocation(pick);
        setOpen(false);
        setActive(-1);
        onPick(pick);
    };

    const items: Item[] = [];

    if (query.length < 2) {
        recent.forEach((p, i) => items.push({ key: `r${i}`, group: 'Pencarian terakhir', label: p.label, icon: Clock, run: () => choose(p) }));
    } else if (data) {
        data.areas.forEach((a) =>
            items.push({
                key: `a${a.slug}`,
                group: 'Kampus & kawasan',
                label: a.label,
                sub: a.sub,
                icon: GraduationCap,
                run: () => choose({ label: a.label, params: { area: a.slug, lokasi: a.label } }),
            }),
        );
        data.places.forEach((p, i) =>
            items.push({
                key: `p${i}`,
                group: 'Lokasi',
                label: p.label,
                sub: p.sub,
                icon: KIND_ICON[p.kind] ?? MapPin,
                run: () => choose({ label: p.sub ? `${p.label}, ${p.sub}` : p.label, params: { lokasi: p.label, lat: String(p.lat), lng: String(p.lng) } }),
            }),
        );
        data.properties.forEach((p) =>
            items.push({
                key: `k${p.slug}`,
                group: 'Kos',
                label: p.label,
                sub: p.sub,
                icon: House,
                run: () => {
                    setOpen(false);
                    router.visit(`/kos/${p.slug}`);
                },
            }),
        );
    }

    const showEmpty = query.length >= 3 && !loading && data !== null && items.length === 0;
    const showList = open && (items.length > 0 || loading || showEmpty);

    useLayoutEffect(() => {
        if (!showList) {
            return;
        }

        const place = () => setRect(inputRef.current?.getBoundingClientRect() ?? null);
        place();
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);

        return () => {
            window.removeEventListener('resize', place);
            window.removeEventListener('scroll', place, true);
        };
    }, [showList, items.length]);

    const onKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowDown' && items.length) {
            e.preventDefault();
            setOpen(true);
            setActive((i) => (i + 1) % items.length);
        } else if (e.key === 'ArrowUp' && items.length) {
            e.preventDefault();
            setActive((i) => (i <= 0 ? items.length - 1 : i - 1));
        } else if (e.key === 'Enter' && showList && active >= 0 && items[active]) {
            e.preventDefault();
            items[active].run();
        } else if (e.key === 'Escape') {
            setOpen(false);
        }
    };

    let lastGroup = '';

    return (
        <>
            <input
                {...props}
                ref={inputRef}
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                    setOpen(true);
                    setActive(-1);
                }}
                onFocus={() => {
                    setRecent(getRecentLocations());
                    setOpen(true);
                }}
                onBlur={() => setOpen(false)}
                onKeyDown={onKeyDown}
                role="combobox"
                aria-autocomplete="list"
                aria-expanded={showList}
                aria-controls={listId}
                aria-activedescendant={showList && active >= 0 ? `${listId}-${active}` : undefined}
                autoComplete="off"
                className={className}
            />
            {showList &&
                rect &&
                createPortal(
                    <ul
                        data-lenis-prevent
                        id={listId}
                        role="listbox"
                        style={listStyle(rect)}
                        className={cn(
                            'z-[1300] animate-in overflow-y-auto rounded-[14px] border border-line bg-surface p-1.5 text-left shadow-pop duration-150 fade-in-0',
                            listClassName,
                        )}
                    >
                        {items.map((item, i) => {
                            const header = item.group !== lastGroup ? item.group : null;
                            lastGroup = item.group;

                            return (
                                <li key={item.key} role="presentation">
                                    {header && <p className="px-3 pt-2 pb-1 text-[11px] font-semibold tracking-wide text-ink-3 uppercase">{header}</p>}
                                    <div
                                        id={`${listId}-${i}`}
                                        role="option"
                                        aria-selected={i === active}
                                        // mousedown agar terpilih sebelum input kehilangan fokus
                                        onMouseDown={(e) => {
                                            e.preventDefault();
                                            item.run();
                                        }}
                                        onMouseEnter={() => setActive(i)}
                                        className={cn('flex cursor-pointer items-center gap-2.5 rounded-[10px] px-3 py-2.5 text-ink', i === active && 'bg-ice')}
                                    >
                                        <item.icon className="size-4 shrink-0 text-ink-2" strokeWidth={1.75} />
                                        <span className="min-w-0">
                                            <span className="block truncate text-[15px]">{item.label}</span>
                                            {item.sub && <span className="block truncate text-[12px] text-ink-2">{item.sub}</span>}
                                        </span>
                                    </div>
                                </li>
                            );
                        })}
                        {loading && items.length === 0 && <li className="px-3 py-2.5 text-[14px] text-ink-2">Mencari…</li>}
                        {showEmpty && <li className="px-3 py-2.5 text-[14px] text-ink-2">Tidak ada saran. Tekan Cari untuk mencari “{query}”.</li>}
                    </ul>,
                    document.body,
                )}
        </>
    );
}
