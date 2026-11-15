<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Pencarian lokasi umum di Indonesia lewat Photon (OpenStreetMap): jalan, stasiun, mal, kelurahan, kecamatan, kota.
 * Sengaja OSM, bukan Google: peta Seatap memakai OpenStreetMap dan konten Places Google tidak boleh dipakai di peta lain.
 * Gagal atau dimatikan = daftar kosong, sehingga pencarian tetap jalan dengan data area dan kos sendiri.
 */
class PlaceSearch
{
    /** Hasil bising yang tidak berguna untuk mencari kos. */
    private const SKIP_VALUES = ['bus_stop', 'bus_station', 'platform', 'stop_position', 'milestone', 'crossing', 'traffic_signals'];

    public static function enabled(): bool
    {
        return (bool) config('services.place_search.enabled');
    }

    /**
     * @return list<array{label: string, sub: string, lat: float, lng: float, kind: string}>
     */
    public static function suggest(string $query, int $limit = 6): array
    {
        $query = trim(preg_replace('/\s+/', ' ', $query) ?? '');

        if (! self::enabled() || mb_strlen($query) < 3) {
            return [];
        }

        $found = Cache::remember('places:'.sha1(mb_strtolower($query)), now()->addDay(), function () use ($query) {
            try {
                // bbox Indonesia; lang=default = nama lokal (Jawa Barat, bukan West Java).
                $response = Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'Seatap/1.0 ('.config('app.url').')'])
                    ->get((string) config('services.place_search.url'), ['q' => $query, 'limit' => 12, 'lang' => 'default', 'bbox' => '95,-11,141,6']);
            } catch (\Throwable) {
                return null;
            }

            return $response->ok() ? ($response->json('features') ?? []) : null;
        });

        // Gagal jangan di-cache lama: hasil null dibuang supaya percobaan berikutnya memanggil layanan lagi.
        if ($found === null) {
            Cache::forget('places:'.sha1(mb_strtolower($query)));

            return [];
        }

        $seen = [];
        $out = [];

        foreach ($found as $feature) {
            $p = $feature['properties'] ?? [];
            $xy = $feature['geometry']['coordinates'] ?? null;

            if (($p['countrycode'] ?? '') !== 'ID' || ! $xy || empty($p['name']) || in_array($p['osm_value'] ?? '', self::SKIP_VALUES, true)) {
                continue;
            }

            $sub = collect([$p['district'] ?? null, $p['city'] ?? null, $p['county'] ?? null, $p['state'] ?? null])->filter()->unique()->take(3)->implode(', ');
            $key = mb_strtolower($p['name'].'|'.$sub);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = ['label' => $p['name'], 'sub' => $sub, 'lat' => (float) $xy[1], 'lng' => (float) $xy[0], 'kind' => self::kind($p)];

            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * Hasil terbaik untuk teks bebas (tekan Cari tanpa memilih saran).
     *
     * @return array{label: string, lat: float, lng: float}|null
     */
    public static function first(string $query): ?array
    {
        $hit = self::suggest($query, 1)[0] ?? null;

        return $hit ? ['label' => trim($hit['label'].($hit['sub'] ? ', '.$hit['sub'] : '')), 'lat' => $hit['lat'], 'lng' => $hit['lng']] : null;
    }

    /** @param  array<string, mixed>  $p */
    private static function kind(array $p): string
    {
        $key = $p['osm_key'] ?? '';
        $value = $p['osm_value'] ?? '';

        return match (true) {
            $key === 'railway' || $value === 'train_station' => 'stasiun',
            $key === 'highway' => 'jalan',
            $value === 'mall' || $value === 'supermarket' => 'mal',
            in_array($value, ['university', 'college', 'school'], true) => 'kampus',
            $key === 'place' && in_array($value, ['city', 'town', 'municipality', 'county', 'state'], true) => 'kota',
            $key === 'place' => 'wilayah',
            $key === 'boundary' => 'wilayah',
            default => 'tempat',
        };
    }
}
