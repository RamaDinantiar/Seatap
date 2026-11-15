import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import { useEffect } from 'react';
import { MapContainer, Marker, TileLayer, useMap, useMapEvents } from 'react-leaflet';

const pin = L.divIcon({
    className: '',
    html: '<span style="display:block;width:22px;height:22px;border-radius:999px;background:#252525;border:4px solid #fafafa;box-shadow:0 4px 12px rgba(37,37,37,.35);transform:translate(-50%,-50%)"></span>',
    iconSize: [0, 0],
});

function ClickToMove({ onChange }: { onChange: (lat: number, lng: number) => void }) {
    useMapEvents({ click: (e) => onChange(e.latlng.lat, e.latlng.lng) });

    return null;
}

/** Pusatkan peta bila titik berubah dari luar (mis. hasil pencarian alamat) dan berada di luar area yang terlihat. */
function Recenter({ lat, lng }: { lat: number; lng: number }) {
    const map = useMap();

    useEffect(() => {
        if (!map.getBounds().contains([lat, lng])) {
            map.setView([lat, lng], 17);
        }
    }, [map, lat, lng]);

    return null;
}

/** Pin peta yang bisa digeser untuk titik lokasi properti (UI/UX Brief 6.2). */
export function PinMap({ lat, lng, onChange, className }: { lat: number; lng: number; onChange: (lat: number, lng: number) => void; className?: string }) {
    return (
        <MapContainer center={[lat, lng]} zoom={15} className={className}>
            <TileLayer
                className="map-tiles-mono"
                url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            />
            <ClickToMove onChange={onChange} />
            <Recenter lat={lat} lng={lng} />
            <Marker
                position={[lat, lng]}
                draggable
                icon={pin}
                eventHandlers={{
                    dragend: (e) => {
                        const p = (e.target as L.Marker).getLatLng();
                        onChange(p.lat, p.lng);
                    },
                }}
            />
        </MapContainer>
    );
}
