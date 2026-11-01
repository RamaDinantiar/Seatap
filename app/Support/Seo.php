<?php

namespace App\Support;

use App\Models\Property;

/**
 * Data SEO halaman publik, dirakit di server agar masuk ke HTML hasil SSR (dibaca mesin pencari tanpa JavaScript).
 * Ditampilkan oleh komponen `<Seo>` di frontend: judul, deskripsi, canonical, Open Graph, Twitter, robots, JSON-LD.
 */
class Seo
{
    public const DEFAULT_IMAGE = '/images/og-seatap.jpg';

    /**
     * @param  list<array<string, mixed>>  $jsonLd
     * @return array{title: string, description: string, canonical: string, image: string, type: string, robots: ?string, json_ld: list<array<string, mixed>>}
     */
    public static function make(string $title, string $description, string $path, ?string $image = null, string $type = 'website', ?string $robots = null, array $jsonLd = []): array
    {
        return [
            'title' => $title,
            'description' => mb_strimwidth(trim((string) preg_replace('/\s+/', ' ', $description)), 0, 160, '…'),
            'canonical' => self::absolute($path),
            'image' => self::absolute($image ?: self::DEFAULT_IMAGE),
            'type' => $type,
            'robots' => $robots,
            'json_ld' => $jsonLd,
        ];
    }

    public static function absolute(string $pathOrUrl): string
    {
        return preg_match('#^https?://#', $pathOrUrl) ? $pathOrUrl : url($pathOrUrl);
    }

    /** @return array<string, mixed> */
    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Seatap',
            'url' => url('/'),
            'inLanguage' => 'id-ID',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/cari').'?lokasi={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function organization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'Seatap',
            'url' => url('/'),
            'logo' => url('/apple-touch-icon.png'),
        ];
    }

    /**
     * Kos sebagai LodgingBusiness. Koordinat yang dipakai adalah lokasi publik (sudah disamarkan), bukan alamat persis.
     *
     * @return array<string, mixed>
     */
    public static function lodging(Property $property): array
    {
        $prices = $property->roomTypes->pluck('monthly_price')->filter();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LodgingBusiness',
            'name' => $property->name,
            'description' => mb_strimwidth((string) $property->description, 0, 300, '…'),
            'url' => route('property.show', $property),
            'image' => $property->photos->take(6)->map(fn ($p) => self::absolute($p->url()))->values()->all(),
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $property->district,
                'addressRegion' => $property->city,
                'addressCountry' => 'ID',
            ],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $property->public_lat, 'longitude' => $property->public_lng],
            'priceRange' => $prices->isEmpty() ? null : collect([$prices->min(), $prices->max()])->unique()
                ->map(fn ($v) => 'Rp'.number_format((int) $v, 0, ',', '.'))->implode(' – ').' per bulan',
            'amenityFeature' => $property->facilities->merge($property->roomTypes->flatMap->facilities)->unique('id')
                ->map(fn ($f) => ['@type' => 'LocationFeatureSpecification', 'name' => $f->name, 'value' => true])->values()->all(),
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $items  [nama, path]
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($item, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => self::absolute($item[1]),
            ])->all(),
        ];
    }
}
