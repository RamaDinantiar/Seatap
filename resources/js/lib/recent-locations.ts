/** Pencarian lokasi terakhir, disimpan di perangkat ini saja (localStorage), maksimal 5. */

export type LocationPick = { label: string; params: Record<string, string> };

const KEY = 'seatap.recent-locations';
const MAX = 5;

export function getRecentLocations(): LocationPick[] {
    try {
        const raw = JSON.parse(localStorage.getItem(KEY) ?? '[]') as unknown;

        return Array.isArray(raw) ? (raw.filter((p) => p && typeof p.label === 'string' && p.params && typeof p.params === 'object') as LocationPick[]).slice(0, MAX) : [];
    } catch {
        return [];
    }
}

export function saveRecentLocation(pick: LocationPick): void {
    if (!pick.label.trim()) {
        return;
    }

    try {
        const next = [pick, ...getRecentLocations().filter((p) => p.label.toLowerCase() !== pick.label.toLowerCase())].slice(0, MAX);
        localStorage.setItem(KEY, JSON.stringify(next));
    } catch {
        // Penyimpanan tidak tersedia (mode privat, dll.): riwayat sekadar tidak tersimpan.
    }
}
