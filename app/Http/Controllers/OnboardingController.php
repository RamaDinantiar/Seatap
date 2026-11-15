<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Enums\Occupation;
use App\Models\Area;
use App\Models\Facility;
use App\Models\OwnerProfile;
use App\Models\TenantProfile;
use App\Support\SearchPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Langkah lanjutan setelah membuat akun (langkah 1 = formulir daftar). Setiap langkah disimpan sendiri dan boleh
 * dilewati: akun sudah jadi sejak langkah 1, jadi berhenti di tengah tidak menghilangkan pendaftaran.
 * Pencari kos: kebutuhan kos → profil. Pemilik kos: data usaha.
 */
class OnboardingController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->isOwner()) {
            $profile = $user->ownerProfile()->firstOrCreate();

            return $profile->onboarding_completed_at
                ? redirect($user->homeRoute())
                : Inertia::render('auth/onboarding', [
                    'role' => 'pemilik',
                    'business' => self::business($profile),
                    'propertyCounts' => OwnerProfile::PROPERTY_COUNTS,
                ]);
        }

        $profile = $user->tenantProfile()->firstOrCreate();

        return $profile->onboarding_completed_at
            ? redirect($user->homeRoute())
            : Inertia::render('auth/onboarding', [
                'role' => 'penyewa',
                'preferences' => $profile->preferences,
                'profile' => self::tenantProfile($profile),
                'areaOptions' => Area::orderBy('sort_order')->get(['slug', 'name']),
                'facilityOptions' => Facility::where('is_filterable', true)->orderBy('scope')->orderBy('sort_order')->get(['id', 'name']),
                'genders' => Gender::options(),
                'occupations' => Occupation::options(),
            ]);
    }

    public function savePreferences(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isTenant(), 403);
        $request->user()->tenantProfile()->updateOrCreate([], ['preferences' => SearchPreferences::fromRequest($request) ?: null]);

        return back();
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isTenant(), 403);
        $data = $request->validate([
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'occupation' => ['nullable', Rule::enum(Occupation::class)],
            'institution' => ['nullable', 'string', 'max:120'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
        ]);
        $request->user()->tenantProfile()->updateOrCreate([], $data);

        return back();
    }

    public function saveBusiness(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);
        $request->user()->ownerProfile()->updateOrCreate([], self::validateBusiness($request));

        return back();
    }

    /** Tandai selesai (juga dipakai tombol "Lewati semua"), lalu lanjut ke tujuan semula atau beranda akun. */
    public function finish(Request $request): RedirectResponse
    {
        $user = $request->user();
        $relation = $user->isOwner() ? $user->ownerProfile() : $user->tenantProfile();
        $relation->updateOrCreate([], ['onboarding_completed_at' => now()]);

        return redirect()->intended($user->homeRoute());
    }

    /** @return array<string, string> */
    public static function validateBusiness(Request $request): array
    {
        return $request->validate([
            'business_name' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'expected_properties' => ['nullable', Rule::in(array_keys(OwnerProfile::PROPERTY_COUNTS))],
        ]);
    }

    /** @return array{business_name: string|null, city: string|null, expected_properties: string|null} */
    public static function business(OwnerProfile $profile): array
    {
        return ['business_name' => $profile->business_name, 'city' => $profile->city, 'expected_properties' => $profile->expected_properties];
    }

    /** @return array<string, string|null> */
    public static function tenantProfile(TenantProfile $profile): array
    {
        return [
            'gender' => $profile->gender?->value,
            'occupation' => $profile->occupation?->value,
            'institution' => $profile->institution,
            'emergency_contact_name' => $profile->emergency_contact_name,
            'emergency_contact_phone' => $profile->emergency_contact_phone,
        ];
    }
}
