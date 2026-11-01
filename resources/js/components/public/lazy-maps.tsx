import { type ComponentProps, lazy, Suspense, useSyncExternalStore } from 'react';
import type { PropertyMap as Map } from '@/components/public/property-map';
import type RouteMapType from '@/components/public/route-map';

// Leaflet (~40 KB gzip) baru diunduh saat peta benar-benar ditampilkan, bukan di muatan awal halaman publik (TRD 14).
const PropertyMapImpl = lazy(() => import('@/components/public/property-map').then((m) => ({ default: m.PropertyMap })));
const RouteMapImpl = lazy(() => import('@/components/public/route-map'));

const noop = () => () => {};

/** false saat render di server (SSR) dan saat hydration, true setelahnya: Leaflet hanya bisa berjalan di browser. */
function useIsClient(): boolean {
    return useSyncExternalStore(
        noop,
        () => true,
        () => false,
    );
}

function MapPlaceholder({ className }: { className?: string }) {
    return <div className={`${className ?? ''} animate-pulse bg-ice`} aria-hidden="true" />;
}

export function PropertyMap(props: ComponentProps<typeof Map>) {
    if (!useIsClient()) {
        return <MapPlaceholder className={props.className} />;
    }

    return (
        <Suspense fallback={<MapPlaceholder className={props.className} />}>
            <PropertyMapImpl {...props} />
        </Suspense>
    );
}

/** Peta lokasi + rute dari kampus terdekat / lokasi pengguna (dimuat terpisah, hanya di browser). */
export function RouteMap(props: ComponentProps<typeof RouteMapType>) {
    if (!useIsClient()) {
        return <MapPlaceholder className={`h-[420px] rounded-2xl ${props.className ?? ''}`} />;
    }

    return (
        <Suspense fallback={<MapPlaceholder className={`h-[420px] rounded-2xl ${props.className ?? ''}`} />}>
            <RouteMapImpl {...props} />
        </Suspense>
    );
}
