<?php

namespace App\Queries;

use App\Models\Area;
use App\Models\Property;
use App\Support\PlaceSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Pencarian kos (PRD PUB-01). Lokal memakai haversine di PHP; produksi memakai
 * PostGIS ST_DWithin seperti di TRD 6.1 dengan antarmuka yang sama.
 */
class PropertySearch
{
    public const SORTS = ['relevan', 'termurah', 'termahal', 'terdekat', 'terbaru'];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{results: Collection<int, array{property: Property, distance: ?float, price: int}>, center: ?array{lat: float, lng: float, label: string}, expanded: ?array{radius_km: float, nearest_km: float, nearest_name: string, nearest_place: string}}
     */
    public function run(array $filters): array
    {
        $center = $this->resolveCenter($filters);
        $explicitRadius = isset($filters['radius']) && (float) $filters['radius'] > 0;
        $radiusKm = (float) ($filters['radius'] ?? ($center ? 10 : 0));

        $query = Property::query()
            ->published()
            ->with(['photos', 'facilities', 'roomTypes.facilities']);

        if (empty($filters['penuh'])) {
            $query->hasAvailability();
        }

        if (in_array($filters['tipe'] ?? null, ['putra', 'putri', 'campur'], true)) {
            $query->where('gender_type', $filters['tipe']);
        }

        if (! empty($filters['eksklusif'])) {
            $query->where('is_exclusive', true);
        }

        $facilityIds = array_filter((array) ($filters['fasilitas'] ?? []));
        foreach ($facilityIds as $facilityId) {
            $query->where(fn ($q) => $q
                ->whereHas('facilities', fn ($f) => $f->where('facilities.id', $facilityId))
                ->orWhereHas('roomTypes.facilities', fn ($f) => $f->where('facilities.id', $facilityId)));
        }

        if (! $center && ! empty($filters['lokasi'])) {
            $query->where(fn ($q) => self::textMatch($q, (string) $filters['lokasi']));
        }

        $min = (int) ($filters['harga_min'] ?? 0);
        $max = (int) ($filters['harga_maks'] ?? 0);

        $all = $query->get()
            ->map(fn (Property $p) => [
                'property' => $p,
                'distance' => $center ? self::distanceKm($center['lat'], $center['lng'], $p->public_lat, $p->public_lng) : null,
                'price' => (int) $p->roomTypes->min('monthly_price'),
            ])
            ->filter(fn ($r) => (! $min || $r['price'] >= $min) && (! $max || $r['price'] <= $max));

        $results = $all->filter(fn ($r) => ! $center || $radiusKm <= 0 || $r['distance'] <= $radiusKm);
        $expanded = null;

        // Tidak ada kos dalam radius: tampilkan kos terdekat (maksimal 100 km) dan beri tahu jaraknya. Hanya bila pengguna
        // tidak menetapkan radius sendiri; radius yang dipilih pengguna selalu dihormati.
        if ($center && ! $explicitRadius && $results->isEmpty() && $all->isNotEmpty()) {
            $nearest = $all->sortBy('distance')->values();

            if ($nearest->first()['distance'] <= 100) {
                $results = $nearest->take(12);
                $first = $nearest->first()['property'];
                $expanded = [
                    'radius_km' => $radiusKm,
                    'nearest_km' => round($nearest->first()['distance'], 1),
                    'nearest_name' => $first->name,
                    'nearest_place' => collect([$first->district, $first->city])->filter()->implode(', '),
                ];
            }
        }

        $results = match ($filters['urut'] ?? 'relevan') {
            'termurah' => $results->sortBy('price'),
            'termahal' => $results->sortByDesc('price'),
            'terbaru' => $results->sortByDesc(fn ($r) => $r['property']->published_at),
            'terdekat' => $results->sortBy('distance'),
            default => $center
                ? $results->sortBy(fn ($r) => $expanded ? $r['distance'] : $r['distance'] - min(2, $r['property']->roomTypes->sum('available_count') * 0.1))
                : $results->sortByDesc(fn ($r) => $r['property']->roomTypes->sum('available_count')),
        };

        return ['results' => $results->values(), 'center' => $center, 'expanded' => $expanded];
    }

    /**
     * Cocokkan teks bebas dengan nama, kecamatan, kota, kelurahan, atau jalan kos.
     *
     * @param  Builder<Property>  $q
     */
    private static function textMatch(Builder $q, string $text): void
    {
        $term = '%'.$text.'%';
        $q->where('name', 'like', $term)->orWhere('district', 'like', $term)
            ->orWhere('city', 'like', $term)->orWhere('village', 'like', $term)->orWhere('street_name', 'like', $term);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{lat: float, lng: float, label: string}|null
     */
    private function resolveCenter(array $filters): ?array
    {
        if (isset($filters['lat'], $filters['lng']) && is_numeric($filters['lat']) && is_numeric($filters['lng'])) {
            return ['lat' => (float) $filters['lat'], 'lng' => (float) $filters['lng'], 'label' => (string) ($filters['lokasi'] ?? 'Lokasi pilihan')];
        }

        if (! empty($filters['area'])) {
            $area = Area::where('slug', $filters['area'])->first();
        } elseif (! empty($filters['lokasi'])) {
            $area = self::matchArea((string) $filters['lokasi']);
        }

        if (isset($area)) {
            return ['lat' => $area->lat, 'lng' => $area->lng, 'label' => $area->name];
        }

        // Teks bebas yang bukan area: kalau cocok dengan nama/kecamatan/kota/jalan kos, tetap cari sebagai teks.
        // Bila tidak ada kos yang cocok, cari lokasinya di OpenStreetMap lalu cari kos di sekitarnya.
        $text = trim((string) ($filters['lokasi'] ?? ''));
        if ($text !== '' && PlaceSearch::enabled() && ! Property::published()->where(fn ($q) => self::textMatch($q, $text))->exists()) {
            return PlaceSearch::first($text);
        }

        return null;
    }

    /**
     * Area yang namanya, nama singkatnya, atau aliasnya sama persis dengan teks, atau muncul sebagai kata utuh di dalamnya.
     * Tanpa potongan teks: "Kemang" tidak boleh cocok dengan "Kemanggisan", dan "Bandung" bukan area "Tel-U Bandung".
     */
    public static function matchArea(string $term): ?Area
    {
        $needle = mb_strtolower(trim($term));

        if ($needle === '') {
            return null;
        }

        $word = fn (string $haystack, string $word) => $word !== '' && (bool) preg_match('/(?<![\p{L}\p{N}])'.preg_quote($word, '/').'(?![\p{L}\p{N}])/u', $haystack);

        return Area::all()->first(function (Area $area) use ($needle, $word) {
            // Nama lengkap, bagian sebelum koma ("Universitas Indonesia" dari "Universitas Indonesia, Depok"), nama singkat, dan alias.
            // Bagian kota setelah koma sengaja tidak dipakai: "Depok" bukan sama dengan area UI.
            $names = collect([$area->name, explode(',', $area->name)[0], $area->short_name, ...($area->aliases ?? [])])->map(fn ($n) => mb_strtolower(trim((string) $n)))->filter();

            // Teks yang diketik sama dengan salah satu nama, atau nama itu muncul utuh di dalam teks ("kos dekat ui").
            // Nama kota ("Bandung") tidak dipetakan ke satu kampus: itu dicari sebagai teks kota.
            return $names->contains(fn ($n) => $n === $needle || $word($needle, $n));
        });
    }

    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
