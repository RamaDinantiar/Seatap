import { router } from '@inertiajs/react';
import { CalendarDays, LoaderCircle, LocateFixed, type LucideIcon, Navigation, Search, Wallet } from 'lucide-react';
import { useLayoutEffect, useRef, useState } from 'react';
import { LocationAutocomplete } from '@/components/public/location-autocomplete';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type LocationPick, saveRecentLocation } from '@/lib/recent-locations';
import { cn } from '@/lib/utils';

const TYPES = [
    { value: '', label: 'Semua Kos' },
    { value: 'putra', label: 'Putra' },
    { value: 'putri', label: 'Putri' },
    { value: 'campur', label: 'Campur' },
];

const PRICES = [
    { value: '', label: 'Semua harga' },
    { value: '0-1000000', label: 'Di bawah Rp1.000.000' },
    { value: '1000000-1500000', label: 'Rp1.000.000 - 1.500.000' },
    { value: '1500000-2000000', label: 'Rp1.500.000 - 2.000.000' },
    { value: '2000000-0', label: 'Di atas Rp2.000.000' },
];

const DURATIONS = [
    { value: 'bulanan', label: 'Bulanan (Paling Populer)' },
    { value: 'tahunan', label: 'Tahunan' },
];

/** Panel pencarian hero dari Figma: tab tipe kos gelap + bar putih tiga kolom. */
export function SearchPanel({
    onSearch,
    processing = false,
}: {
    /** Bila diisi, hasil ditangani halaman pemanggil (beranda) alih-alih pindah ke /cari. */
    onSearch?: (query: Record<string, string>) => void;
    processing?: boolean;
}) {
    const [type, setType] = useState('');
    const [location, setLocation] = useState('');
    // Saran yang dipilih (area, lokasi umum, atau pencarian terakhir) membawa parameter tepat; mengetik ulang membatalkannya.
    const [picked, setPicked] = useState<LocationPick | null>(null);
    const [locating, setLocating] = useState(false);
    const [locateError, setLocateError] = useState<string | null>(null);
    const [price, setPrice] = useState('');
    const [duration, setDuration] = useState('bulanan');

    // Posisi & lebar pil diukur dari tombol aktif; diukur ulang saat font termuat / ukuran layar berubah.
    const tabsRef = useRef<HTMLDivElement>(null);
    const [thumb, setThumb] = useState<{ left: number; width: number } | null>(null);
    const [thumbReady, setThumbReady] = useState(false);

    useLayoutEffect(() => {
        const measure = () => {
            const el = tabsRef.current?.querySelector<HTMLElement>(`[data-type="${type}"]`);

            if (el) setThumb({ left: el.offsetLeft, width: el.offsetWidth });
        };

        measure();
        // Transisi baru aktif setelah posisi awal terpasang, supaya pil tidak meluncur dari kiri saat dimuat.
        const frame = requestAnimationFrame(() => setThumbReady(true));
        window.addEventListener('resize', measure);
        void document.fonts?.ready.then(measure);

        return () => {
            cancelAnimationFrame(frame);
            window.removeEventListener('resize', measure);
        };
    }, [type]);

    const run = (place: Record<string, string>) => {
        const [min, max] = price ? price.split('-') : ['', ''];
        const query: Record<string, string> = { ...place };

        if (type) query.tipe = type;
        if (min && min !== '0') query.harga_min = min;
        if (max && max !== '0') query.harga_maks = max;
        if (duration === 'tahunan') query.durasi = 'tahunan';

        if (onSearch) onSearch(query);
        else router.get('/cari', query);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const text = location.trim();

        if (picked && picked.label === location) {
            run(picked.params);

            return;
        }

        // Teks bebas: server mencari lokasinya (area Seatap, nama kos, atau OpenStreetMap).
        if (text) saveRecentLocation({ label: text, params: { lokasi: text } });
        run(text ? { lokasi: text } : {});
    };

    const nearMe = () => {
        setLocateError(null);

        if (!('geolocation' in navigator)) {
            setLocateError('Browser ini tidak mendukung lokasi.');

            return;
        }

        setLocating(true);
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                setLocating(false);
                run({ lokasi: 'Lokasi saya', lat: String(pos.coords.latitude), lng: String(pos.coords.longitude), radius: '3' });
            },
            () => {
                setLocating(false);
                setLocateError('Izin lokasi ditolak. Ketik lokasi tujuan Anda, atau izinkan lokasi di pengaturan browser.');
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    };

    return (
        <form onSubmit={submit} className="relative w-full max-w-[1150px]" role="search" aria-label="Cari kos">
            {/* Tab tipe kos */}
            <div className="flex rounded-t-[28px] bg-smoke p-2 pb-0 sm:inline-flex">
                <div
                    ref={tabsRef}
                    className="relative scrollbar-none flex w-full gap-1 overflow-x-auto rounded-full bg-charcoal p-[5px] sm:w-auto"
                    role="radiogroup"
                    aria-label="Tipe kos"
                >
                    {/* Pil putih yang meluncur ke pilihan aktif. */}
                    <span
                        aria-hidden="true"
                        className={cn(
                            'absolute top-[5px] left-0 h-[42px] rounded-full bg-white shadow-[0_2px_8px_rgba(0,0,0,0.18)]',
                            thumbReady && 'transition-[translate,width] duration-500 ease-[cubic-bezier(0.65,0,0.35,1)]',
                            !thumb && 'opacity-0',
                        )}
                        style={{ width: thumb?.width ?? 0, translate: `${thumb?.left ?? 0}px 0` }}
                    />
                    {TYPES.map((t) => (
                        <button
                            key={t.value}
                            type="button"
                            role="radio"
                            data-type={t.value}
                            aria-checked={type === t.value}
                            onClick={() => setType(t.value)}
                            className={cn(
                                'relative z-10 h-[42px] flex-1 shrink-0 rounded-full px-2.5 text-[13px] font-semibold whitespace-nowrap transition-colors duration-500 ease-[cubic-bezier(0.65,0,0.35,1)] sm:flex-none sm:px-8 sm:text-sm',
                                type === t.value ? 'text-ink' : 'text-smoke hover:text-white/70',
                            )}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>
            </div>

            {/* Bar pencarian */}
            <div className="grid gap-4 rounded-[28px] rounded-t-none bg-smoke p-5 shadow-[0_16px_40px_rgba(37,37,37,0.12)] sm:rounded-tr-[28px] md:grid-cols-[1.4fr_1fr_1fr_auto] md:items-center md:gap-0 md:px-8 md:py-6">
                <label className="relative block md:border-r md:border-line md:pr-6">
                    <span className="block text-[11px] font-medium tracking-wide text-ink-3 uppercase">Lokasi / Kampus / Kantor</span>
                    <span className="mt-1.5 flex items-center gap-2">
                        <Navigation className="size-4 shrink-0 text-ink" strokeWidth={1.75} />
                        <LocationAutocomplete
                            value={location}
                            onChange={(v) => {
                                setLocation(v);
                                setPicked(null);
                            }}
                            onPick={(p) => {
                                setLocation(p.label);
                                setPicked(p);
                            }}
                            placeholder="Kampus, kantor, stasiun, jalan, atau kota"
                            className="min-h-10 w-full min-w-0 bg-transparent text-[15px] text-ink outline-none placeholder:text-ink"

                            aria-label="Lokasi, kampus, atau kantor"
                        />
                        <button
                            type="button"
                            onClick={nearMe}
                            disabled={locating}
                            aria-label="Gunakan lokasi saya"
                            title="Dekat saya"
                            className="grid size-10 shrink-0 place-items-center rounded-full text-ink hover:bg-ice disabled:opacity-60"
                        >
                            {locating ? <LoaderCircle className="size-4 animate-spin" /> : <LocateFixed className="size-4" strokeWidth={1.75} />}
                        </button>
                    </span>
                    {locateError && (
                        <span className="mt-1.5 block text-[12px] text-danger" role="alert">
                            {locateError}
                        </span>
                    )}
                </label>
                <PanelSelect label="Kisaran Harga" icon={Wallet} value={price} onChange={setPrice} options={PRICES} className="md:border-r md:border-line md:px-6" />
                <PanelSelect label="Durasi Sewa" icon={CalendarDays} value={duration} onChange={setDuration} options={DURATIONS} className="md:px-6" />
                <button
                    type="submit"
                    disabled={processing}
                    className="flex h-[52px] items-center justify-center gap-2 rounded-full bg-charcoal px-8 text-sm font-semibold text-smoke transition-colors hover:bg-[#3a3a3a] disabled:opacity-80"
                >
                    {processing ? <LoaderCircle className="size-4 animate-spin" /> : <Search className="size-4" />}
                    Cari Kos
                </button>
            </div>
        </form>
    );
}

// Radix Select tidak menerima value kosong.
const ALL = '__semua__';

function PanelSelect({
    label,
    icon: Icon,
    value,
    onChange,
    options,
    className,
}: {
    label: string;
    icon: LucideIcon;
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
    className?: string;
}) {
    return (
        <div className={cn('block', className)}>
            <span className="block text-[11px] font-medium tracking-wide text-ink-3 uppercase">{label}</span>
            <Select value={value || ALL} onValueChange={(v) => onChange(v === ALL ? '' : v)}>
                <SelectTrigger
                    aria-label={label}
                    className="mt-1.5 h-auto min-h-10 w-full gap-2 rounded-none border-0 bg-transparent p-0 text-[15px] text-ink hover:border-0 [&>svg:last-child]:text-ink"
                >
                    <Icon className="size-4 shrink-0 text-ink" strokeWidth={1.75} />
                    <span className="min-w-0 flex-1 truncate text-left">
                        <SelectValue />
                    </span>
                </SelectTrigger>
                <SelectContent position="popper" align="start" sideOffset={16} className="min-w-[260px]">
                    {options.map((o) => (
                        <SelectItem key={o.value || ALL} value={o.value || ALL}>
                            {o.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
