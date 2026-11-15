<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Facility;
use App\Queries\PropertySearch;
use App\Support\Present;
use App\Support\SearchPreferences;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(Request $request, PropertySearch $search): Response
    {
        $filters = $request->only(['lokasi', 'area', 'lat', 'lng', 'radius', 'tipe', 'harga_min', 'harga_maks', 'fasilitas', 'urut', 'penuh', 'eksklusif', 'durasi']);

        return $this->render($request, $search, $filters);
    }

    /**
     * Halaman area (/area/sekitar-ui-depok): halaman hasil pencarian yang bisa diindeks, bukan pengalihan,
     * agar pencarian seperti "kos dekat UI Depok" mendarat di URL tetap dengan judul & deskripsi sendiri.
     */
    public function area(Request $request, Area $area, PropertySearch $search): Response
    {
        return $this->render($request, $search, [
            ...$request->only(['tipe', 'harga_min', 'harga_maks', 'fasilitas', 'urut', 'penuh', 'eksklusif', 'durasi']),
            'area' => $area->slug, 'lokasi' => $area->name, 'radius' => $area->default_radius_m / 1000,
        ], $area);
    }

    /** @param  array<string, mixed>  $filters */
    private function render(Request $request, PropertySearch $search, array $filters, ?Area $landing = null): Response
    {
        $result = $search->run($filters);
        $favoriteIds = $request->user()?->favorites()->pluck('properties.id')->all() ?? [];

        $perPage = 12;
        $page = max(1, (int) $request->integer('halaman', 1));
        $all = $result['results'];

        // Pencari dengan preferensi tersimpan dan pencarian tanpa filter: tawarkan "Terapkan preferensi saya" (tidak otomatis,
        // supaya pengguna tetap bisa melihat semua kos).
        $prefs = $request->routeIs('tenant.search') ? $request->user()?->tenantProfile?->preferences : null;
        $prefFilters = SearchPreferences::toFilters($prefs);
        $preference = $prefFilters && ! array_filter($filters)
            ? ['summary' => SearchPreferences::summary($prefs), 'url' => '/akun/cari?'.http_build_query($prefFilters)]
            : null;

        // Pencari yang login mencari dari dalam area akun (/akun/cari) agar menu akunnya tetap terlihat.
        return Inertia::render($request->routeIs('tenant.search') ? 'tenant/search' : 'public/search', [
            'filters' => $filters,
            'preference' => $preference,
            'center' => $result['center'],
            // Tidak ada kos dalam radius: halaman menampilkan kos terdekat beserta jaraknya.
            'expanded' => $result['expanded'],
            'total' => $all->count(),
            'page' => $page,
            'lastPage' => max(1, (int) ceil($all->count() / $perPage)),
            'items' => $all->forPage($page, $perPage)->values()->map(fn ($r) => Present::propertyCard($r['property'], $r['distance'], $favoriteIds)),
            // Penanda peta untuk seluruh hasil (dibatasi 300, TRD 6.1).
            'markers' => $all->take(300)->map(fn ($r) => [
                'slug' => $r['property']->slug,
                'name' => $r['property']->name,
                'lat' => $r['property']->public_lat,
                'lng' => $r['property']->public_lng,
                'price' => $r['price'],
            ])->values(),
            'facilityOptions' => Facility::where('is_filterable', true)->orderBy('scope')->orderBy('sort_order')->get(['id', 'name', 'scope']),
            'areaOptions' => Area::orderBy('sort_order')->get(['slug', 'name', 'short_name']),
            'seo' => $this->seo($request, $filters, $result['center'], $all->count(), $page, $landing),
        ]);
    }

    /**
     * Canonical: pencarian per area menunjuk ke /area/{slug} (satu URL per area, tidak ganda dengan /cari?area=…).
     * Variasi dengan filter harga/fasilitas/urutan/halaman tidak diindeks (noindex, follow) agar tidak menjadi
     * ribuan halaman tipis yang isinya mirip.
     *
     * @param  array<string, mixed>  $filters
     * @param  array{lat: float, lng: float, label: string}|null  $center
     * @return array<string, mixed>
     */
    private function seo(Request $request, array $filters, ?array $center, int $total, int $page, ?Area $landing): array
    {
        $area = $landing ?? (! empty($filters['area']) ? Area::where('slug', $filters['area'])->first() : null);
        $refined = collect($filters)->except(['area', 'lokasi', 'radius'])->filter(fn ($v) => filled($v))->isNotEmpty() || $page > 1;
        $label = $center['label'] ?? null;

        return Seo::make(
            $label ? "Kos di sekitar {$label}" : 'Cari kos',
            $label
                ? "{$total} kos dengan kamar tersedia di sekitar {$label}. Bandingkan harga, fasilitas, dan jarak, lalu ajukan sewa langsung ke pemilik di Seatap."
                : "Cari kos berdasarkan lokasi, harga, dan fasilitas. {$total} kos dengan kamar tersedia, diperbarui langsung oleh pemilik.",
            $area ? route('area.show', $area, false) : '/cari',
            robots: $refined || ($label && ! $area) || $request->routeIs('tenant.search') ? 'noindex, follow' : null,
            jsonLd: $area ? [Seo::breadcrumbs([['Beranda', '/'], ['Cari kos', '/cari'], ["Kos di sekitar {$area->name}", route('area.show', $area, false)]])] : [],
        );
    }
}
