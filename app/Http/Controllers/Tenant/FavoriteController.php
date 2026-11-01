<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FavoriteController extends TenantController
{
    public function index(): Response
    {
        $favorites = auth()->user()->favorites()->with(['photos', 'facilities', 'roomTypes.facilities'])->get();

        return Inertia::render('tenant/favorites', [
            'favorites' => $favorites->map(fn ($p) => Present::propertyCard($p, null, [$p->id])),
        ]);
    }

    public function toggle(Property $property): RedirectResponse
    {
        // Hanya properti yang tayang yang bisa difavoritkan (yang tidak tayang tetap bisa dihapus dari favorit).
        $alreadySaved = auth()->user()->favorites()->whereKey($property->id)->exists();
        abort_unless($alreadySaved || $property->status === PropertyStatus::Aktif, 404);

        $result = auth()->user()->favorites()->toggle([$property->id => ['created_at' => now()]]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => $result['attached'] ? 'Disimpan ke favorit.' : 'Dihapus dari favorit.',
        ]);
    }
}
