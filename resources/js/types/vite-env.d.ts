/// <reference types="vite/client" />

interface ImportMetaEnv {
    /** Sumber ubin peta (mis. MapTiler/Stadia untuk trafik produksi besar). Kosong = OpenStreetMap. */
    readonly VITE_MAP_TILE_URL?: string;
    readonly VITE_MAP_ATTRIBUTION?: string;
    /** Server rute OSRM. Kosong = routing.openstreetmap.de (komunitas, pemakaian wajar). */
    readonly VITE_ROUTING_URL?: string;
}
