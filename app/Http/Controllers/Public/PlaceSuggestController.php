<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Property;
use App\Support\PlaceSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Saran di kolom pencarian lokasi: kampus/kawasan Seatap, lokasi umum Indonesia (OpenStreetMap), dan nama kos.
 * Publik dan hanya membaca; hanya teks yang diketik yang dikirim ke layanan lokasi, dari server (bukan dari browser).
 */
class PlaceSuggestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim($request->string('q')->toString());

        if (mb_strlen($q) < 2) {
            return response()->json(['areas' => [], 'places' => [], 'properties' => []]);
        }

        $needle = mb_strtolower($q);
        $startsWord = fn (string $text) => (bool) preg_match('/(?<![\p{L}\p{N}])'.preg_quote($needle, '/').'/u', mb_strtolower($text));

        $areas = Area::orderByDesc('is_featured')->orderBy('sort_order')->get()
            ->filter(fn (Area $a) => collect([$a->name, $a->short_name, ...($a->aliases ?? [])])->contains(fn ($n) => $startsWord((string) $n)))
            ->take(5)
            ->map(fn (Area $a) => ['slug' => $a->slug, 'label' => $a->name, 'sub' => $a->city, 'type' => $a->type])
            ->values();

        $properties = Property::published()
            ->where(fn ($p) => $p->where('name', 'like', '%'.$q.'%')->orWhere('street_name', 'like', '%'.$q.'%'))
            ->limit(4)->get(['slug', 'name', 'district', 'city'])
            ->map(fn (Property $p) => ['slug' => $p->slug, 'label' => $p->name, 'sub' => collect([$p->district, $p->city])->filter()->implode(', ')]);

        return response()->json([
            'areas' => $areas,
            'places' => PlaceSearch::suggest($q),
            'properties' => $properties,
        ]);
    }
}
