import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import { useEffect, useLayoutEffect, useMemo, useRef } from 'react';
import { MapContainer, Marker, TileLayer, useMap } from 'react-leaflet';
import { router } from '@inertiajs/react';
import { priceMarker } from '@/lib/format';
import { MAP_TILES } from '@/lib/maps';
import { MOTION_OK } from '@/lib/motion';
import { gsap } from '@/lib/motion-core';

export type MapMarker = { slug: string; name: string; lat: number; lng: number; price: number };

function FitBounds({ markers, center, flyIn }: { markers: MapMarker[]; center?: { lat: number; lng: number } | null; flyIn?: boolean }) {
    const map = useMap();
    const flown = useRef(false);
    // Array penanda dibuat ulang setiap render induk; efek hanya perlu jalan bila isinya berubah.
    const key = `${markers.map((m) => `${m.slug}:${m.lat}:${m.lng}`).join('|')}#${center?.lat ?? ''},${center?.lng ?? ''}`;
    const latest = useRef({ markers, center });

    useLayoutEffect(() => {
        latest.current = { markers, center };
    });

    useEffect(() => {
        const { markers, center } = latest.current;
        const target = markers.length > 0 ? L.latLngBounds(markers.map((m) => [m.lat, m.lng])) : center ? L.latLng(center.lat, center.lng).toBounds(1500) : null;

        if (!target) return;

        map.invalidateSize();

        if (!flyIn || flown.current || !window.matchMedia(MOTION_OK).matches) {
            map.fitBounds(target, { padding: [48, 48], maxZoom: 15, animate: flown.current });

            return;
        }

        // Pembuka (sekali per peta): mulai dari pandangan jauh, "terbang" ke area hasil,
        // lalu pin harga bermunculan satu per satu.
        flown.current = true;
        const el = map.getContainer();
        const finalZoom = Math.min(map.getBoundsZoom(target, false, L.point(96, 96)), 15);
        el.classList.add('map-intro');
        map.setView(target.getCenter(), Math.max(finalZoom - 4, 5), { animate: false });

        let popped = false;
        const popMarkers = () => {
            if (popped) return;

            popped = true;
            el.classList.remove('map-intro');
            gsap.fromTo(
                el.querySelectorAll('.price-marker'),
                { scale: 0, autoAlpha: 0 },
                { scale: 1, autoAlpha: 1, duration: 0.6, ease: 'back.out(2.2)', stagger: 0.07, clearProps: 'transform,opacity,visibility' },
            );
        };
        const start = window.setTimeout(() => {
            map.once('moveend', popMarkers);
            map.flyTo(target.getCenter(), finalZoom, { duration: 1.6, easeLinearity: 0.2 });
        }, 350);
        // Cadangan bila event moveend tidak datang (mis. tab di latar belakang).
        const fallback = window.setTimeout(popMarkers, 2600);

        return () => {
            window.clearTimeout(start);
            window.clearTimeout(fallback);
            map.off('moveend', popMarkers);
            el.classList.remove('map-intro');
        };
    }, [map, key, flyIn]);

    return null;
}

/** Peta hasil pencarian: penanda berisi harga mulai, penanda aktif Charcoal (UI/UX Brief 4). */
export function PropertyMap({
    markers,
    center,
    activeSlug,
    onMoveEnd,
    className,
    flyIn = false,
}: {
    markers: MapMarker[];
    center?: { lat: number; lng: number } | null;
    activeSlug?: string | null;
    onMoveEnd?: (center: { lat: number; lng: number }) => void;
    className?: string;
    /** Animasi pembuka: terbang dari jauh ke area hasil, lalu pin muncul bergantian (beranda). */
    flyIn?: boolean;
}) {
    const initial = useMemo(() => (center ? [center.lat, center.lng] : markers[0] ? [markers[0].lat, markers[0].lng] : [-6.2, 106.82]) as [number, number], []); // eslint-disable-line react-hooks/exhaustive-deps

    return (
        <MapContainer center={initial} zoom={13} scrollWheelZoom className={className} attributionControl>
            <TileLayer className="map-tiles-mono" url={MAP_TILES.url} attribution={MAP_TILES.attribution} />
            <FitBounds markers={markers} center={center} flyIn={flyIn} />
            {onMoveEnd && <MoveListener onMoveEnd={onMoveEnd} />}
            {markers.map((m) => (
                <Marker
                    key={m.slug}
                    position={[m.lat, m.lng]}
                    zIndexOffset={m.slug === activeSlug ? 1000 : 0}
                    icon={L.divIcon({
                        className: '',
                        html: `<span class="price-marker ${m.slug === activeSlug ? 'is-active' : ''}" title="${escapeHtml(m.name)}">${priceMarker(m.price)}</span>`,
                        iconSize: [0, 0],
                    })}
                    eventHandlers={{ click: () => router.visit(`/kos/${m.slug}`) }}
                    title={m.name}
                />
            ))}
        </MapContainer>
    );
}

function MoveListener({ onMoveEnd }: { onMoveEnd: (center: { lat: number; lng: number }) => void }) {
    const map = useMap();

    useEffect(() => {
        let first = true;
        const handler = () => {
            if (first) {
                first = false;

                return;
            }

            const c = map.getCenter();
            onMoveEnd({ lat: c.lat, lng: c.lng });
        };
        map.on('moveend', handler);

        return () => {
            map.off('moveend', handler);
        };
    }, [map, onMoveEnd]);

    return null;
}

/** Nama properti diketik pemilik: lolos-kan sebelum disisipkan ke HTML penanda Leaflet. */
function escapeHtml(value: string): string {
    return value.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c] ?? c);
}
