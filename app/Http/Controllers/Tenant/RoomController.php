<?php

namespace App\Http\Controllers\Tenant;

use App\Models\Area;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends TenantController
{
    public function show(): Response|RedirectResponse
    {
        $tenancy = $this->currentTenancy();

        if (! $tenancy) {
            return redirect()->route('tenant.home');
        }

        $tenancy->load(['room.roomType.facilities', 'property.facilities', 'property.photos', 'property.owner']);
        $property = $tenancy->property;

        return Inertia::render('tenant/room', [
            'tenancy' => Present::tenancy($tenancy),
            'property' => [
                'name' => $property->name,
                'address' => $property->address_line,
                'rules' => $property->rules,
                'photo' => $property->coverUrl(),
                // Penghuni berhak atas lokasi persis (TRD 6.2): titik asli, bukan yang digeser.
                'lat' => (float) $property->lat,
                'lng' => (float) $property->lng,
                'common_facilities' => $property->facilities->map(fn ($f) => ['name' => $f->name, 'icon' => $f->icon]),
            ],
            'roomFacilities' => $tenancy->room->roomType->facilities->map(fn ($f) => ['name' => $f->name, 'icon' => $f->icon]),
            'owner' => Present::person($property->owner),
            'nearby' => Area::nearest((float) $property->lat, (float) $property->lng),
        ]);
    }
}
