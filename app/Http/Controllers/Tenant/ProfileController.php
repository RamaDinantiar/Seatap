<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Privacy\DeleteAccount;
use App\Enums\Gender;
use App\Enums\Occupation;
use App\Http\Controllers\Account\DataPrivacyController;
use App\Models\Area;
use App\Models\Facility;
use App\Support\SearchPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends TenantController
{
    public function edit(DeleteAccount $delete): Response
    {
        $user = auth()->user();
        $profile = $user->tenantProfile()->firstOrCreate();

        return Inertia::render('tenant/profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'gender' => $profile->gender?->value,
                'occupation' => $profile->occupation?->value,
                'institution' => $profile->institution,
                'emergency_contact_name' => $profile->emergency_contact_name,
                'emergency_contact_phone' => $profile->emergency_contact_phone,
            ],
            'genders' => Gender::options(),
            'occupations' => Occupation::options(),
            'preferences' => $profile->preferences,
            'areaOptions' => Area::orderBy('sort_order')->get(['slug', 'name']),
            'facilityOptions' => Facility::where('is_filterable', true)->orderBy('scope')->orderBy('sort_order')->get(['id', 'name']),
            'privacy' => DataPrivacyController::panel($delete),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'occupation' => ['nullable', Rule::enum(Occupation::class)],
            'institution' => ['nullable', 'string', 'max:120'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user = auth()->user();
        $user->update(['name' => $data['name']]);
        $user->tenantProfile()->updateOrCreate([], Arr::except($data, 'name'));

        return back()->with('toast', ['type' => 'success', 'message' => 'Profil disimpan.']);
    }

    /** Ubah preferensi pencarian, termasuk lokasi tujuan cari kos. */
    public function updatePreferences(Request $request): RedirectResponse
    {
        auth()->user()->tenantProfile()->updateOrCreate([], ['preferences' => SearchPreferences::fromRequest($request) ?: null]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Preferensi pencarian disimpan.']);
    }
}
