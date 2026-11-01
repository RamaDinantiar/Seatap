<?php

namespace App\Support;

/**
 * Titik peta publik properti (TRD 6.2): lokasi asli digeser 100–300 m ke arah acak, agar alamat persis
 * tidak bisa ditebak dari peta sebelum pengajuan sewa disetujui. Alamat lengkap hanya untuk penghuni & pemilik.
 */
class GeoPrivacy
{
    public const MIN_METERS = 100;

    public const MAX_METERS = 300;

    /** @return array{0: float, 1: float} [lat, lng] yang sudah digeser */
    public static function fuzz(float $lat, float $lng): array
    {
        $meters = mt_rand(self::MIN_METERS, self::MAX_METERS);
        $bearing = deg2rad(mt_rand(0, 359));

        return [
            round($lat + ($meters * cos($bearing)) / 111_320, 7),
            round($lng + ($meters * sin($bearing)) / (111_320 * cos(deg2rad($lat))), 7),
        ];
    }

    /** Jarak dua titik dalam meter (haversine). */
    public static function meters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6_371_000 * 2 * asin(min(1, sqrt($a)));
    }
}
