<?php

namespace App\Models;

use App\Support\GeoPrivacy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<mixed>|null $aliases
 * @property bool $is_featured
 * @property float $lat
 * @property float $lng
 */
class Area extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'is_featured' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /**
     * Kampus/kawasan terdekat dari sebuah titik (jarak garis lurus), untuk "Dekat dengan" dan titik awal rute.
     *
     * @return list<array{slug: string, name: string, short_name: string, lat: float, lng: float, meters: int}>
     */
    public static function nearest(float $lat, float $lng, int $maxMeters = 6000, int $limit = 3): array
    {
        return array_values(self::query()->get(['slug', 'name', 'short_name', 'lat', 'lng'])
            ->map(fn (Area $a) => [
                'slug' => $a->slug, 'name' => $a->name, 'short_name' => $a->short_name,
                'lat' => (float) $a->lat, 'lng' => (float) $a->lng,
                'meters' => (int) round(GeoPrivacy::meters($lat, $lng, (float) $a->lat, (float) $a->lng)),
            ])
            ->filter(fn ($a) => $a['meters'] <= $maxMeters)
            ->sortBy('meters')->take($limit)->values()->all());
    }
}
