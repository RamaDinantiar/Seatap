<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Membaca titik dari tautan Google Maps yang ditempel pemilik kos. Tautan pendek (maps.app.goo.gl) diikuti manual
 * dan hanya ke host Google yang diizinkan, lewat HTTPS, maksimal 4 lompatan: mencegah server dipakai untuk
 * mengakses alamat sembarang (SSRF).
 */
class GoogleMapsLink
{
    private const HOSTS = ['maps.app.goo.gl', 'goo.gl', 'g.co', 'google.com', 'www.google.com', 'maps.google.com'];

    private const MAX_HOPS = 4;

    public static function isAllowed(string $url): bool
    {
        $parts = parse_url($url);

        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port'])) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        if (! in_array($host, self::HOSTS, true)) {
            return false;
        }

        // google.com dan goo.gl punya banyak layanan lain; hanya jalur peta yang diterima.
        return match ($host) {
            'maps.app.goo.gl', 'maps.google.com' => true,
            'goo.gl' => str_starts_with($parts['path'] ?? '', '/maps'),
            'g.co' => str_starts_with($parts['path'] ?? '', '/maps'),
            default => str_starts_with($parts['path'] ?? '', '/maps'),
        };
    }

    /**
     * Titik dari bentuk tautan panjang. Penanda tempat (!3d..!4d..) diutamakan daripada pusat tampilan (@lat,lng).
     *
     * @return array{lat: float, lng: float}|null
     */
    public static function coordinates(string $url): ?array
    {
        $url = urldecode($url);

        foreach (['/!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/', '/@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/', '/[?&](?:q|ll|query|destination)=(-?\d{1,3}\.\d+),\s*(-?\d{1,3}\.\d+)/'] as $pattern) {
            if (preg_match($pattern, $url, $m)) {
                $lat = (float) $m[1];
                $lng = (float) $m[2];

                // Hanya titik di wilayah Indonesia (sama dengan validasi titik peta properti).
                if ($lat >= -11 && $lat <= 6 && $lng >= 95 && $lng <= 141) {
                    return ['lat' => $lat, 'lng' => $lng];
                }
            }
        }

        return null;
    }

    /**
     * @return array{lat: float, lng: float, url: string}|null null bila tautan tidak valid, bukan tautan Google Maps, atau tidak memuat titik
     */
    public static function resolve(string $url): ?array
    {
        $url = trim($url);

        for ($hop = 0; $hop <= self::MAX_HOPS; $hop++) {
            if (! self::isAllowed($url)) {
                return null;
            }

            if ($point = self::coordinates($url)) {
                return [...$point, 'url' => $url];
            }

            try {
                $response = Http::withoutRedirecting()->timeout(5)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Seatap/1.0)'])->get($url);
            } catch (\Throwable) {
                return null;
            }

            $next = $response->header('Location');
            if (! $response->redirect() || $next === '') {
                return null;
            }

            $url = $next;
        }

        return null;
    }
}
