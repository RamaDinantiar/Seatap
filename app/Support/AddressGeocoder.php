<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Titik awal pin dari teks alamat, lewat OpenStreetMap (Nominatim). Sengaja BUKAN koordinat dari Google: konten Places
 * tidak boleh dipakai di peta non-Google. Pemilik tetap menggeser pin ke bangunan yang benar sebelum menyimpan.
 */
class AddressGeocoder
{
    /** @return array{lat: float, lng: float}|null */
    public static function locate(string $address): ?array
    {
        $address = trim(preg_replace('/\s+/', ' ', $address) ?? '');

        if (mb_strlen($address) < 5) {
            return null;
        }

        return Cache::remember('geocode:'.sha1(mb_strtolower($address)), now()->addDays(30), function () use ($address) {
            try {
                $response = Http::timeout(6)
                    ->withHeaders(['User-Agent' => 'Seatap/1.0 ('.config('app.url').')', 'Accept-Language' => 'id'])
                    ->get(rtrim((string) config('services.nominatim.url'), '/').'/search', ['format' => 'jsonv2', 'limit' => 1, 'countrycodes' => 'id', 'q' => $address]);
            } catch (\Throwable) {
                return null;
            }

            $hit = $response->ok() ? ($response->json()[0] ?? null) : null;

            return $hit && isset($hit['lat'], $hit['lon']) ? ['lat' => (float) $hit['lat'], 'lng' => (float) $hit['lon']] : null;
        });
    }
}
