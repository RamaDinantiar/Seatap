/**
 * Sumber peta & rute. Bawaannya layanan OpenStreetMap komunitas (gratis, untuk pemakaian wajar).
 * Untuk trafik produksi yang besar, arahkan ke penyedia berbayar atau server sendiri lewat .env:
 *   VITE_MAP_TILE_URL, VITE_MAP_ATTRIBUTION, VITE_ROUTING_URL (server OSRM).
 */
export const MAP_TILES = {
    url: import.meta.env.VITE_MAP_TILE_URL || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    attribution: import.meta.env.VITE_MAP_ATTRIBUTION || '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
};

export const ROUTING_URL: string = (import.meta.env.VITE_ROUTING_URL || 'https://routing.openstreetmap.de').replace(/\/$/, '');

/** Tautan petunjuk arah Google Maps (aplikasi di HP, situs di desktop); tanpa titik awal = dari lokasi pengguna. */
export function directionsUrl(to: { lat: number; lng: number }, from?: { lat: number; lng: number } | null, mode: 'foot' | 'car' = 'car'): string {
    const params = new URLSearchParams({ api: '1', destination: `${to.lat},${to.lng}`, travelmode: mode === 'foot' ? 'walking' : 'driving' });

    if (from) params.set('origin', `${from.lat},${from.lng}`);

    return `https://www.google.com/maps/dir/?${params.toString()}`;
}

export function distanceLabel(meters: number): string {
    return meters < 1000 ? `${Math.round(meters / 10) * 10} m` : `${(meters / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} km`;
}

export function durationLabel(seconds: number): string {
    const minutes = Math.max(1, Math.round(seconds / 60));

    return minutes < 60 ? `${minutes} menit` : `${Math.floor(minutes / 60)} jam ${minutes % 60} menit`;
}
