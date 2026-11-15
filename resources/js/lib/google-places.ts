/**
 * Pemuat Google Places untuk pencarian alamat pemilik kos. Hanya dimuat di formulir tambah properti, dan hanya bila
 * kunci diisi di server. Kunci tampil di browser, jadi harus dibatasi ke domain Seatap di Google Cloud Console.
 */

export type PlaceSelection = {
    placeId: string;
    address: string;
    street: string;
    village: string;
    district: string;
    city: string;
    province: string;
};

type AddressComponent = { longText?: string; types: string[] };
type PlaceLike = { id: string; formattedAddress?: string; addressComponents?: AddressComponent[]; fetchFields(opts: { fields: string[] }): Promise<void> };
type SelectEvent = Event & { placePrediction: { toPlace(): PlaceLike } };
export type AutocompleteElement = HTMLElement & { includedRegionCodes?: string[]; placeholder?: string };

type GoogleNamespace = { maps: { importLibrary(name: string): Promise<Record<string, unknown>> } };

let loading: Promise<void> | null = null;

function loadScript(key: string): Promise<void> {
    loading ??= new Promise<void>((resolve, reject) => {
        const w = window as unknown as { google?: GoogleNamespace };

        if (w.google?.maps?.importLibrary) {
            resolve();

            return;
        }

        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&loading=async&v=weekly&language=id&region=ID`;
        script.async = true;
        script.onload = () => resolve();
        script.onerror = () => {
            loading = null;
            reject(new Error('Google Maps tidak dapat dimuat.'));
        };
        document.head.appendChild(script);
    });

    return loading;
}

/** Buat elemen pencarian alamat. Hanya Indonesia. */
export async function createAddressSearch(key: string, onSelect: (place: PlaceSelection) => void): Promise<AutocompleteElement> {
    await loadScript(key);

    const google = (window as unknown as { google: GoogleNamespace }).google;
    const lib = (await google.maps.importLibrary('places')) as { PlaceAutocompleteElement: new (options?: Record<string, unknown>) => AutocompleteElement };
    const element = new lib.PlaceAutocompleteElement({ includedRegionCodes: ['id'], placeholder: 'Cari nama kos atau alamat di Google Maps' });

    element.addEventListener('gmp-select', async (event) => {
        const place = (event as SelectEvent).placePrediction.toPlace();

        // Hanya teks alamat dan place ID. Koordinat dari Google sengaja tidak diambil: konten Places tidak boleh dipakai
        // di peta non-Google, dan titik pin ditentukan pemilik sendiri.
        await place.fetchFields({ fields: ['id', 'formattedAddress', 'addressComponents'] });

        const pick = (...types: string[]) => place.addressComponents?.find((c) => types.some((t) => c.types.includes(t)))?.longText ?? '';

        onSelect({
            placeId: place.id,
            address: place.formattedAddress ?? '',
            street: pick('route'),
            village: pick('administrative_area_level_4', 'sublocality_level_1'),
            district: pick('administrative_area_level_3', 'sublocality'),
            city: pick('administrative_area_level_2'),
            province: pick('administrative_area_level_1'),
        });
    });

    return element;
}
