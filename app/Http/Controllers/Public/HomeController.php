<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Property;
use App\Queries\PropertySearch;
use App\Support\Present;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(Request $request, PropertySearch $search): Response
    {
        $favoriteIds = $request->user()?->favorites()->pluck('properties.id')->all() ?? [];

        // Hasil + peta baru dikirim setelah pengunjung menekan "Cari Kos" di hero (catatan Figma:
        // "Maps muncul ketika user melakukan pencarian").
        $filters = $request->only(['lokasi', 'area', 'lat', 'lng', 'radius', 'tipe', 'harga_min', 'harga_maks', 'durasi']);
        $searched = $request->boolean('cari');
        $nearby = $searched ? $search->run($filters) : null;

        // Kos terbaru untuk tab "Semua / Eksklusif / Putri / Putra / Campur" di beranda: halaman menampilkan 3 per tab,
        // jadi cukup kirim 3 terbaru per tab (maks. 15 kos), bukan seluruh kos yang tayang.
        $base = fn () => Property::published()->hasAvailability()->latest('published_at')->limit(3);
        $ids = $base()->pluck('id')
            ->merge($base()->where('is_exclusive', true)->pluck('id'))
            ->merge(collect(['putri', 'putra', 'campur'])->flatMap(fn ($g) => $base()->where('gender_type', $g)->pluck('id')))
            ->unique();
        $featured = Property::whereKey($ids)->with(['photos', 'facilities', 'roomTypes.facilities'])->latest('published_at')->get();

        // Jumlah kos per area dihitung dari data nyata (PRD PUB-04 KP2), dengan aturan yang sama seperti pencarian
        // (tayang, ada kamar kosong, jarak lokasi publik ≤ radius area) tetapi cukup satu query ringan untuk semua area.
        $points = Property::published()->hasAvailability()->get(['id', 'public_lat', 'public_lng']);
        $areas = Area::where('is_featured', true)->orderBy('sort_order')->get()->map(fn (Area $area) => [
            'slug' => $area->slug,
            'name' => $area->short_name,
            'full_name' => $area->name,
            'image' => $area->image_path,
            'count' => $points->filter(fn ($p) => PropertySearch::distanceKm($area->lat, $area->lng, $p->public_lat, $p->public_lng) <= $area->default_radius_m / 1000)->count(),
        ]);

        return Inertia::render('public/home', [
            'nearby' => $nearby ? [
                'filters' => $filters,
                'total' => $nearby['results']->count(),
                'center' => $nearby['center'],
                // Tidak ada kos dalam radius: hasil berisi kos terdekat, beserta jaraknya.
                'expanded' => $nearby['expanded'],
                'items' => $nearby['results']->take(4)->map(fn ($r) => Present::propertyCard($r['property'], $r['distance'], $favoriteIds))->values(),
            ] : null,
            'featured' => $featured->map(fn ($p) => Present::propertyCard($p, null, $favoriteIds)),
            'areas' => $areas,
            'totalAvailable' => $points->count(),
            'seo' => Seo::make(
                'Cari kos dengan kamar yang benar-benar tersedia',
                "Cari kos dekat kampus dan kantor dengan ketersediaan kamar yang diperbarui langsung oleh pemilik. {$points->count()} kos punya kamar kosong sekarang. Ajukan sewa dan bayar online di Seatap.",
                '/', jsonLd: [Seo::website(), Seo::organization()],
            ),
        ]);
    }
}
