<?php

namespace App\Queries;

use App\Models\Area;
use App\Models\Property;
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
     * @return array{results: Collection<int, array{property: Property, distance: ?float, price: int}>, center: ?array{lat: float, lng: float, label: string}}
     */
    public function run(array $filters): array
    {
        $center = $this->resolveCenter($filters);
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
            $term = '%'.$filters['lokasi'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('district', 'like', $term)
                ->orWhere('city', 'like', $term)->orWhere('village', 'like', $term)->orWhere('street_name', 'like', $term));
        }

        $min = (int) ($filters['harga_min'] ?? 0);
        $max = (int) ($filters['harga_maks'] ?? 0);

        $results = $query->get()
            ->map(fn (Property $p) => [
                'property' => $p,
                'distance' => $center ? self::distanceKm($center['lat'], $center['lng'], $p->public_lat, $p->public_lng) : null,
                'price' => (int) $p->roomTypes->min('monthly_price'),
            ])
            ->filter(fn ($r) => ! $center || $radiusKm <= 0 || $r['distance'] <= $radiusKm)
            ->filter(fn ($r) => (! $min || $r['price'] >= $min) && (! $max || $r['price'] <= $max));

        $results = match ($filters['urut'] ?? 'relevan') {
            'termurah' => $results->sortBy('price'),
            'termahal' => $results->sortByDesc('price'),
            'terbaru' => $results->sortByDesc(fn ($r) => $r['property']->published_at),
            'terdekat' => $results->sortBy('distance'),
            default => $center
                ? $results->sortBy(fn ($r) => $r['distance'] - min(2, $r['property']->roomTypes->sum('available_count') * 0.1))
                : $results->sortByDesc(fn ($r) => $r['property']->roomTypes->sum('available_count')),
        };

        return ['results' => $results->values(), 'center' => $center];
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

        return isset($area) ? ['lat' => $area->lat, 'lng' => $area->lng, 'label' => $area->name] : null;
    }

    public static function matchArea(string $term): ?Area
    {
        $needle = mb_strtolower(trim($term));

        return Area::all()->first(fn (Area $area) => str_contains(mb_strtolower($area->name), $needle)
            || collect($area->aliases)->contains(fn ($alias) => mb_strtolower($alias) === $needle || str_contains($needle, mb_strtolower($alias))));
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
