import { useEffect, useRef, useState } from 'react';
import { createAddressSearch, type PlaceSelection } from '@/lib/google-places';

/** Kolom pencarian alamat Google Maps (Places). Dimuat hanya di browser, setelah kunci tersedia. */
export function GoogleAddressSearch({ apiKey, onSelect }: { apiKey: string; onSelect: (place: PlaceSelection) => void }) {
    const host = useRef<HTMLDivElement>(null);
    const latest = useRef(onSelect);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        latest.current = onSelect;
    }, [onSelect]);

    useEffect(() => {
        let element: HTMLElement | null = null;
        let cancelled = false;

        createAddressSearch(apiKey, (place) => latest.current(place))
            .then((el) => {
                if (cancelled) {
                    return;
                }

                element = el;
                host.current?.appendChild(el);
            })
            .catch(() => setFailed(true));

        return () => {
            cancelled = true;
            element?.remove();
        };
    }, [apiKey]);

    if (failed) {
        return <p className="text-[13px] text-danger">Pencarian Google Maps tidak dapat dimuat. Tempel tautan Google Maps di bawah, atau coba muat ulang halaman.</p>;
    }

    return <div ref={host} className="min-h-10 [color-scheme:light]" />;
}
