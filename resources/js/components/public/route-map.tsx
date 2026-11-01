import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import { Footprints, LocateFixed, Navigation, School } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Circle, CircleMarker, MapContainer, Marker, Polyline, TileLayer, Tooltip, useMap } from 'react-leaflet';
import { MAP_TILES, ROUTING_URL, directionsUrl, distanceLabel, durationLabel } from '@/lib/maps';
import { cn } from '@/lib/utils';

export type NearbyArea = { slug: string; name: string; short_name: string; lat: number; lng: number; meters: number };

type Origin = { key: string; label: string; lat: number; lng: number };
type Mode = 'foot' | 'car';
type Route = { points: [number, number][]; meters: number; seconds: number; straight: boolean };

const PROFILE: Record<Mode, string> = { foot: 'routed-foot/route/v1/foot', car: 'routed-car/route/v1/driving' };

/**
 * Peta lokasi + rute (OpenStreetMap). Rute dihitung layanan routing OSRM (VITE_ROUTING_URL) dari kampus terdekat
 * atau lokasi pengguna; bila layanan tidak bisa dihubungi, peta menampilkan garis lurus beserta jaraknya.
 * `approx`: lokasi perkiraan (lingkaran 300 m, TRD 6.2) untuk publik; tanpa itu titik persis untuk penghuni.
 */
export default function RouteMap({ lat, lng, approx, nearby, className }: { lat: number; lng: number; approx: boolean; nearby: NearbyArea[]; className?: string }) {
    const [origin, setOrigin] = useState<Origin | null>(nearby[0] ? { key: nearby[0].slug, label: nearby[0].short_name, lat: nearby[0].lat, lng: nearby[0].lng } : null);
    const [mode, setMode] = useState<Mode>('foot');
    const [route, setRoute] = useState<Route | null>(null);
    const [status, setStatus] = useState<'idle' | 'loading' | 'locating' | 'error'>('idle');
    const [notice, setNotice] = useState<string | null>(null);

    useEffect(() => {
        if (!origin) {
            setRoute(null);

            return;
        }

        const controller = new AbortController();
        const straight = (): Route => ({
            points: [
                [origin.lat, origin.lng],
                [lat, lng],
            ],
            meters: haversine(origin.lat, origin.lng, lat, lng),
            seconds: 0,
            straight: true,
        });

        setStatus('loading');
        fetch(`${ROUTING_URL}/${PROFILE[mode]}/${origin.lng},${origin.lat};${lng},${lat}?overview=full&geometries=geojson`, { signal: controller.signal })
            .then((r) => (r.ok ? r.json() : Promise.reject(new Error(String(r.status)))))
            .then((data: { code: string; routes?: { distance: number; duration: number; geometry: { coordinates: [number, number][] } }[] }) => {
                const best = data.routes?.[0];

                if (data.code !== 'Ok' || !best) throw new Error(data.code);

                setRoute({ points: best.geometry.coordinates.map(([x, y]) => [y, x]), meters: best.distance, seconds: best.duration, straight: false });
                setStatus('idle');
            })
            .catch((e: unknown) => {
                if (controller.signal.aborted) return;

                setRoute(straight());
                setStatus('error');
                setNotice(e instanceof Error && e.message ? 'Rute jalan tidak tersedia saat ini; ditampilkan jarak garis lurus.' : null);
            });

        return () => controller.abort();
    }, [origin, mode, lat, lng]);

    const locate = () => {
        if (!('geolocation' in navigator)) {
            setNotice('Browser ini tidak mendukung lokasi.');

            return;
        }

        setStatus('locating');
        setNotice(null);
        navigator.geolocation.getCurrentPosition(
            (pos) => setOrigin({ key: 'saya', label: 'Lokasi saya', lat: pos.coords.latitude, lng: pos.coords.longitude }),
            () => {
                setStatus('idle');
                setNotice('Izin lokasi ditolak. Pilih kampus sebagai titik awal, atau izinkan lokasi di pengaturan browser.');
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    };

    const target = useMemo(() => ({ lat, lng }), [lat, lng]);
    const busy = status === 'loading' || status === 'locating';

    return (
        <div className={className}>
            <div className="flex flex-wrap items-center gap-2" role="group" aria-label="Titik awal rute">
                <span className="text-sm text-ink-2">Rute dari</span>
                {nearby.map((a) => (
                    <Chip key={a.slug} active={origin?.key === a.slug} onClick={() => setOrigin({ key: a.slug, label: a.short_name, lat: a.lat, lng: a.lng })}>
                        <School className="size-3.5" /> {a.short_name}
                    </Chip>
                ))}
                <Chip active={origin?.key === 'saya'} onClick={locate}>
                    <LocateFixed className="size-3.5" /> {status === 'locating' ? 'Mencari lokasi…' : 'Lokasi saya'}
                </Chip>
                <span className="mx-1 hidden h-5 w-px bg-line sm:block" aria-hidden="true" />
                <div className="flex gap-1 rounded-full bg-ice p-1" role="radiogroup" aria-label="Moda perjalanan">
                    {(
                        [
                            ['foot', 'Jalan kaki', Footprints],
                            ['car', 'Kendaraan', Navigation],
                        ] as const
                    ).map(([value, label, Icon]) => (
                        <button
                            key={value}
                            type="button"
                            role="radio"
                            aria-checked={mode === value}
                            onClick={() => setMode(value)}
                            className={cn('flex h-8 items-center gap-1.5 rounded-full px-3 text-[13px] font-semibold', mode === value ? 'bg-charcoal text-smoke' : 'text-ink-2')}
                        >
                            <Icon className="size-3.5" /> {label}
                        </button>
                    ))}
                </div>
            </div>

            <div className="relative mt-3 h-[340px] overflow-hidden rounded-2xl sm:h-[380px]">
                <MapContainer center={[lat, lng]} zoom={15} scrollWheelZoom={false} className="absolute inset-0" attributionControl>
                    <TileLayer className="map-tiles-mono" url={MAP_TILES.url} attribution={MAP_TILES.attribution} />
                    {approx ? (
                        <Circle center={[lat, lng]} radius={300} pathOptions={{ color: '#252525', weight: 1.5, fillColor: '#252525', fillOpacity: 0.12 }} />
                    ) : (
                        <Marker position={[lat, lng]} icon={pin} title="Lokasi kos" />
                    )}
                    {origin && (
                        <CircleMarker center={[origin.lat, origin.lng]} radius={7} pathOptions={{ color: '#fafafa', weight: 3, fillColor: '#2557a7', fillOpacity: 1 }}>
                            <Tooltip direction="top" offset={[0, -8]} permanent className="route-label">
                                {origin.label}
                            </Tooltip>
                        </CircleMarker>
                    )}
                    {route && <Polyline positions={route.points} pathOptions={{ color: '#2557a7', weight: 5, opacity: 0.85, dashArray: route.straight ? '6 8' : undefined }} />}
                    {/* Ujung rute jalan bisa berhenti di jalan terdekat yang dapat dilalui; sambungkan ke titik kos. */}
                    {route && !route.straight && haversine(...(route.points.at(-1) ?? [lat, lng]), lat, lng) > 30 && (
                        <Polyline positions={[route.points.at(-1) ?? [lat, lng], [lat, lng]]} pathOptions={{ color: '#797979', weight: 2, dashArray: '4 6' }} />
                    )}
                    <FitRoute route={route} target={target} />
                </MapContainer>
            </div>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm" aria-live="polite">
                    {busy && <span className="text-ink-2">Menghitung rute…</span>}
                    {!busy && route && origin && (
                        <>
                            <span className="font-semibold">
                                {distanceLabel(route.meters)}
                                {!route.straight && ` · ${durationLabel(route.seconds)}`}
                            </span>{' '}
                            <span className="text-ink-2">
                                {route.straight ? 'garis lurus' : mode === 'foot' ? 'jalan kaki' : 'berkendara'} dari {origin.label}
                                {approx && ' ke area kos'}
                            </span>
                        </>
                    )}
                    {!busy && !origin && <span className="text-ink-2">Pilih titik awal untuk melihat rute.</span>}
                </p>
                <a
                    href={directionsUrl({ lat, lng }, origin, mode)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex h-10 items-center gap-2 rounded-xl bg-charcoal px-4 text-sm font-semibold text-smoke hover:bg-charcoal/90"
                >
                    <Navigation className="size-4" /> Buka di Google Maps
                </a>
            </div>
            {notice && <p className="mt-2 text-[13px] text-warning">{notice}</p>}
            {approx && <p className="mt-2 text-[13px] text-ink-2">Rute menuju lokasi perkiraan (radius 300 m). Alamat lengkap tampil setelah pengajuan sewa disetujui.</p>}
        </div>
    );
}

function Chip({ active, onClick, children }: { active: boolean; onClick: () => void; children: React.ReactNode }) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'flex h-8 items-center gap-1.5 rounded-full border px-3 text-[13px] font-semibold',
                active ? 'border-charcoal bg-charcoal text-smoke' : 'border-line bg-surface hover:border-line-strong',
            )}
        >
            {children}
        </button>
    );
}

function FitRoute({ route, target }: { route: Route | null; target: { lat: number; lng: number } }) {
    const map = useMap();

    useEffect(() => {
        map.invalidateSize();
        const bounds = route ? L.latLngBounds(route.points).extend([target.lat, target.lng]) : L.latLng(target.lat, target.lng).toBounds(900);
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
    }, [map, route, target]);

    return null;
}

const pin = L.divIcon({
    className: '',
    html: '<span style="display:block;width:22px;height:22px;border-radius:999px;background:#252525;border:4px solid #fafafa;box-shadow:0 4px 12px rgba(37,37,37,.35);transform:translate(-50%,-50%)"></span>',
    iconSize: [0, 0],
});

function haversine(lat1: number, lng1: number, lat2: number, lng2: number): number {
    const r = (d: number) => (d * Math.PI) / 180;
    const a = Math.sin(r(lat2 - lat1) / 2) ** 2 + Math.cos(r(lat1)) * Math.cos(r(lat2)) * Math.sin(r(lng2 - lng1) / 2) ** 2;

    return 6371000 * 2 * Math.asin(Math.min(1, Math.sqrt(a)));
}
