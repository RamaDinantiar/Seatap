<?php

namespace App\Http\Controllers\Public;

use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Conversation;
use App\Models\Property;
use App\Support\Present;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function show(Request $request, Property $property): Response
    {
        abort_unless($property->status === PropertyStatus::Aktif, 404);

        $property->load(['photos', 'facilities', 'roomTypes.facilities', 'owner.ownerProfile']);
        $user = $request->user();
        $favoriteIds = $user?->favorites()->pluck('properties.id')->all() ?? [];
        $owner = $property->owner;
        $profile = $owner->ownerProfile;

        // Percakapan yang sudah ada dengan pemilik kos ini: tombol "Hubungi Pemilik" langsung membukanya.
        $conversation = $user?->isTenant() ? Conversation::where('property_id', $property->id)->where('tenant_id', $user->id)->first() : null;

        // Nomor pemilik hanya dibuka untuk pengguna yang sudah masuk (mencegah pengambilan nomor otomatis).
        $waPhone = $user && $profile?->whatsapp_contact_enabled ? ($profile->whatsapp_contact_phone ?? $owner->phone) : null;

        $card = Present::propertyCard($property, null, $favoriteIds);
        $price = 'Rp'.number_format($card['price_from'], 0, ',', '.');

        return Inertia::render('public/property', [
            'seo' => Seo::make(
                "{$property->name} · Kos {$card['gender']['label']} di {$property->district}, {$property->city}",
                "{$property->name}, kos ".mb_strtolower($card['gender']['label'])." di {$card['area']}. Mulai {$price}/bulan, {$card['available_rooms']} kamar tersedia. ".$property->description,
                route('property.show', $property, false), $card['photo'], 'place',
                jsonLd: [Seo::lodging($property), Seo::breadcrumbs([['Beranda', '/'], ['Cari kos', '/cari'], [$property->name, route('property.show', $property, false)]])],
            ),
            'property' => [
                ...$card,
                'description' => $property->description,
                'rules' => $property->rules,
                'deposit' => $property->deposit_amount,
                'billing_cycles' => $property->allowed_billing_cycles,
                'common_facilities' => $property->facilities->map(fn ($f) => ['name' => $f->name, 'icon' => $f->icon]),
                'room_types' => $property->roomTypes->map(fn ($t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'description' => $t->description,
                    'size_m2' => $t->size_m2,
                    'monthly_price' => $t->monthly_price,
                    'yearly_price' => $t->yearly_price,
                    'available' => $t->available_count,
                    'facilities' => $t->facilities->map(fn ($f) => ['name' => $f->name, 'icon' => $f->icon]),
                ]),
                'owner' => [
                    'first_name' => $owner->firstName(),
                    'joined' => $owner->created_at->toDateString(),
                    'verified' => $profile?->kyc_status === 'aktif',
                ],
                'whatsapp_url' => $waPhone ? 'https://wa.me/'.ltrim($waPhone, '+').'?text='.rawurlencode("Halo, saya tertarik dengan {$property->name} di Seatap. Apakah masih ada kamar tersedia?") : null,
            ],
            // Kampus/kawasan terdekat dari titik PUBLIK (yang sudah digeser), untuk "Dekat dengan" & rute.
            'nearby' => Area::nearest((float) $property->public_lat, (float) $property->public_lng),
            'chat' => [
                'can_chat' => $user?->isTenant() ?? false,
                'existing_url' => $conversation?->last_message_at ? route('tenant.messages.show', $conversation) : null,
            ],
            // Isian awal formulir Ajukan Sewa dari preferensi pencarian (tanggal mulai dan durasi bayar).
            'applyDefaults' => [
                'move_in' => ($m = $user?->tenantProfile?->preferences['move_in'] ?? null) && $m > today()->toDateString() && $m <= today()->addDays(60)->toDateString() ? $m : null,
                'cycle' => in_array($c = $user?->tenantProfile?->preferences['cycle'] ?? null, $property->allowed_billing_cycles, true) ? $c : null,
            ],
            'canApply' => $user?->isTenant() ?? false,
            'isGuest' => ! $user,
            'profileComplete' => (bool) $user?->tenantProfile?->isComplete(),
        ]);
    }
}
