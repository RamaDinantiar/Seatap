<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Media\PropertyPhotos;
use App\Actions\Property\PropertyVerification;
use App\Enums\PropertyGender;
use App\Enums\PropertyStatus;
use App\Enums\RoomStatus;
use App\Models\Facility;
use App\Models\Property;
use App\Models\PropertyPhoto;
use App\Support\GeoPrivacy;
use App\Support\GoogleMapsLink;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends OwnerController
{
    public function index(): Response
    {
        $properties = Property::with(['photos', 'rooms:id,property_id,status'])->withCount('roomTypes')
            ->where('owner_id', auth()->id())->orderBy('name')->get()
            ->map(function (Property $p) {
                $counts = $p->rooms->countBy(fn ($r) => $r->status->value);
                $total = $p->rooms->count();
                $occupied = $counts[RoomStatus::Terisi->value] ?? 0;

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'photo' => $p->coverUrl(),
                    'gender' => Present::status($p->gender_type),
                    'status' => Present::status($p->status),
                    'area' => $p->publicArea(),
                    'rooms_total' => $total,
                    'room_types' => $p->room_types_count,
                    'counts' => [
                        'tersedia' => $counts[RoomStatus::Tersedia->value] ?? 0,
                        'dipesan' => $counts[RoomStatus::Dipesan->value] ?? 0,
                        'terisi' => $occupied,
                        'maintenance' => $counts[RoomStatus::Maintenance->value] ?? 0,
                    ],
                    'occupancy' => $total ? round($occupied / $total * 100) : 0,
                ];
            });

        return Inertia::render('owner/properties/index', ['properties' => $properties]);
    }

    public function create(): Response
    {
        return Inertia::render('owner/properties/create', [
            'facilities' => Facility::where('scope', 'umum')->orderBy('sort_order')->get(['id', 'name']),
            'roomFacilities' => Facility::where('scope', 'kamar')->orderBy('sort_order')->get(['id', 'name']),
            'genders' => PropertyGender::options(),
            // Kunci kosong = pencarian Google belum aktif: alamat boleh diisi manual (mode cadangan).
            'googleMapsKey' => config('services.google_maps.key') ?: null,
            'googleAddressRequired' => filled(config('services.google_maps.key')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'gender_type' => ['required', Rule::enum(PropertyGender::class)],
            'description' => ['nullable', 'string', 'max:3000'],
            'address_line' => ['required', 'string', 'max:255'],
            'street_name' => ['nullable', 'string', 'max:120'],
            'village' => ['nullable', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'province' => ['required', 'string', 'max:80'],
            'lat' => ['required', 'numeric', 'between:-11,6'],
            'lng' => ['required', 'numeric', 'between:95,141'],
            'rules' => ['nullable', 'string', 'max:3000'],
            'facility_ids' => ['array'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
            'deposit_amount' => ['required', 'integer', 'min:0'],
            'allowed_billing_cycles' => ['required', 'array', 'min:1'],
            'allowed_billing_cycles.*' => ['in:1,3,6,12'],
            'grace_days' => ['required', 'integer', 'between:0,14'],
            'room_type.name' => ['required', 'string', 'max:80'],
            'room_type.size_m2' => ['nullable', 'numeric', 'between:1,200'],
            'room_type.monthly_price' => ['required', 'integer', 'min:50000'],
            'room_type.facility_ids' => ['array'],
            'rooms.start' => ['required', 'integer', 'min:1'],
            'rooms.count' => ['required', 'integer', 'between:1,100'],
            'rooms.floor' => ['nullable', 'integer', 'between:0,50'],
            // Alamat dari Google Maps: place ID (disimpan permanen) atau tautan yang valid.
            'google_place_id' => ['nullable', 'string', 'max:255'],
            'google_maps_url' => ['nullable', 'string', 'max:1000'],
            'pin_confirmed' => ['boolean'],
        ], [], [
            'name' => 'nama kos', 'address_line' => 'alamat lengkap', 'district' => 'kecamatan', 'city' => 'kota', 'province' => 'provinsi',
            'lat' => 'titik peta', 'room_type.name' => 'nama tipe kamar', 'room_type.monthly_price' => 'harga bulanan',
        ]);

        $fromGoogle = filled($data['google_place_id'] ?? null) || filled($data['google_maps_url'] ?? null);

        if (filled($data['google_maps_url'] ?? null) && ! GoogleMapsLink::isAllowed($data['google_maps_url'])) {
            throw ValidationException::withMessages(['google_maps_url' => 'Tautan harus berasal dari Google Maps.']);
        }
        if (filled(config('services.google_maps.key')) && ! $fromGoogle) {
            throw ValidationException::withMessages(['google_place_id' => 'Pilih alamat kos dari Google Maps, atau tempel tautan Google Maps kos Anda.']);
        }
        if ($fromGoogle && ! ($data['pin_confirmed'] ?? false)) {
            throw ValidationException::withMessages(['pin_confirmed' => 'Pastikan pin sudah tepat di bangunan kos Anda, lalu centang konfirmasi.']);
        }

        $property = Property::create([
            ...Arr::except($data, ['facility_ids', 'room_type', 'rooms', 'pin_confirmed']),
            'address_confirmed_at' => $fromGoogle ? now() : null,
            'owner_id' => auth()->id(),
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            // Titik publik digeser 100–300 m (TRD 6.2); alamat persis hanya untuk penghuni & pemilik.
            ...array_combine(['public_lat', 'public_lng'], GeoPrivacy::fuzz((float) $data['lat'], (float) $data['lng'])),
            'allowed_billing_cycles' => array_map('intval', $data['allowed_billing_cycles']),
            'status' => PropertyStatus::Draf,
        ]);
        $property->facilities()->sync($data['facility_ids'] ?? []);

        $type = $property->roomTypes()->create(Arr::except(Arr::wrap($data['room_type']), 'facility_ids'));
        $type->facilities()->sync($data['room_type']['facility_ids'] ?? []);

        for ($i = 0; $i < $data['rooms']['count']; $i++) {
            $type->rooms()->create(['property_id' => $property->id, 'number' => (string) ($data['rooms']['start'] + $i), 'floor' => $data['rooms']['floor'] ?? null]);
        }

        return redirect()->route('owner.properties.show', $property)
            ->with('toast', ['type' => 'success', 'message' => 'Properti disimpan sebagai draf. Tambahkan minimal 3 foto lalu ajukan verifikasi.']);
    }

    public function show(Property $property): Response
    {
        $this->ensureOwn($property);
        $property->load(['photos', 'facilities', 'roomTypes.facilities', 'roomTypes.rooms']);

        return Inertia::render('owner/properties/show', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
                'slug' => $property->slug,
                'status' => Present::status($property->status),
                'gender' => Present::status($property->gender_type),
                'address' => $property->address_line,
                'description' => $property->description,
                'rules' => $property->rules,
                'deposit' => $property->deposit_amount,
                'billing_cycles' => $property->allowed_billing_cycles,
                'grace_days' => $property->grace_days,
                'reminders_enabled' => $property->reminders_enabled,
                'photos' => $property->photos->map(fn ($p) => ['id' => $p->id, 'url' => $p->url(), 'caption' => $p->caption]),
                'rejection_reason' => $property->rejection_reason,
                'submitted_at' => $property->submitted_at?->toIso8601String(),
                'facilities' => $property->facilities->pluck('name'),
                'lat' => $property->lat,
                'lng' => $property->lng,
                'room_types' => $property->roomTypes->map(fn ($t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'size_m2' => $t->size_m2,
                    'monthly_price' => $t->monthly_price,
                    'yearly_price' => $t->yearly_price,
                    'facilities' => $t->facilities->pluck('name'),
                    'counts' => $t->rooms->countBy(fn ($r) => $r->status->value),
                    'total' => $t->rooms->count(),
                ]),
            ],
            'missing' => in_array($property->status, [PropertyStatus::Draf, PropertyStatus::Ditolak], true) ? PropertyVerification::missingRequirements($property) : [],
            'maxPhotos' => PropertyPhotos::MAX_PHOTOS,
            'roomFacilities' => Facility::where('scope', 'kamar')->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    /** Unggah foto properti, maksimal 5 MB per foto (PRD OWN-PROP-01 KP1). */
    public function storePhotos(Request $request, Property $property, PropertyPhotos $photos): RedirectResponse
    {
        $this->ensureOwn($property);
        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.PropertyPhotos::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photos.*.max' => 'Ukuran foto maksimal 5 MB.',
            'photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photos.*.image' => 'Berkas yang diunggah harus berupa foto.',
        ]);

        /** @var list<UploadedFile> $files */
        $files = $request->file('photos');
        foreach ($files as $file) {
            $photos->store($property, $file);
        }

        return back()->with('toast', ['type' => 'success', 'message' => count($files).' foto diunggah.']);
    }

    public function destroyPhoto(Property $property, PropertyPhoto $photo, PropertyPhotos $photos): RedirectResponse
    {
        $this->ensureOwn($property);
        abort_unless($photo->property_id === $property->id, 404);
        $photos->delete($photo);

        return back()->with('toast', ['type' => 'success', 'message' => 'Foto dihapus.']);
    }

    public function coverPhoto(Property $property, PropertyPhoto $photo, PropertyPhotos $photos): RedirectResponse
    {
        $this->ensureOwn($property);
        abort_unless($photo->property_id === $property->id, 404);
        $photos->makeCover($photo);

        return back()->with('toast', ['type' => 'success', 'message' => 'Foto sampul diganti.']);
    }

    /** Ajukan properti untuk diverifikasi Admin Platform (PRD OWN-PROP-01 KP2–KP3). */
    public function submit(Property $property, PropertyVerification $verification): RedirectResponse
    {
        $this->ensureOwn($property);
        $verification->submit($property);

        return back()->with('toast', ['type' => 'success', 'message' => 'Properti diajukan. Tim Seatap meninjau dalam 1–2 hari kerja.']);
    }

    /** Nyalakan atau matikan pengingat tagihan otomatis untuk properti ini (PRD OWN-INV-04 KP2). */
    public function updateReminders(Request $request, Property $property): RedirectResponse
    {
        $this->ensureOwn($property);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $property->update(['reminders_enabled' => $data['enabled']]);

        return back()->with('toast', ['type' => 'success', 'message' => $data['enabled']
            ? 'Pengingat tagihan otomatis dinyalakan.'
            : 'Pengingat tagihan otomatis dimatikan untuk properti ini.']);
    }

    public function storeRoomType(Request $request, Property $property): RedirectResponse
    {
        $this->ensureOwn($property);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'size_m2' => ['nullable', 'numeric', 'between:1,200'],
            'monthly_price' => ['required', 'integer', 'min:50000'],
            'yearly_price' => ['nullable', 'integer', 'min:50000'],
            'facility_ids' => ['array'],
        ], [], ['name' => 'nama tipe', 'monthly_price' => 'harga bulanan']);

        $type = $property->roomTypes()->create(Arr::except($data, 'facility_ids') + ['sort_order' => $property->roomTypes()->count()]);
        $type->facilities()->sync($data['facility_ids'] ?? []);

        return back()->with('toast', ['type' => 'success', 'message' => 'Tipe kamar ditambahkan.']);
    }
}
