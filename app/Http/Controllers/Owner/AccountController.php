<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Privacy\DeleteAccount;
use App\Http\Controllers\Account\DataPrivacyController;
use App\Http\Controllers\OnboardingController;
use App\Models\OwnerProfile;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Akun pemilik: data akun dan hak atas data pribadi (unduh data, hapus akun). */
class AccountController extends OwnerController
{
    public function show(DeleteAccount $delete): Response
    {
        $user = auth()->user();
        $profile = $user->ownerProfile;

        return Inertia::render('owner/account', [
            'account' => ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'joined' => $user->created_at?->toDateString()],
            'business' => OnboardingController::business($profile ?? new OwnerProfile),
            'propertyCounts' => OwnerProfile::PROPERTY_COUNTS,
            'contact' => [
                'whatsapp_enabled' => (bool) $profile?->whatsapp_contact_enabled,
                'whatsapp_phone' => $profile?->whatsapp_contact_phone,
            ],
            'privacy' => DataPrivacyController::panel($delete),
        ]);
    }

    /**
     * Pilihan kontak di halaman kos: chat di Seatap selalu ada, WhatsApp opsional.
     * Nomor kosong berarti memakai nomor akun.
     */
    public function updateContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp_enabled' => ['required', 'boolean'],
            'whatsapp_phone' => ['nullable', 'string', 'max:20'],
        ]);
        $user = $request->user();

        $phone = filled($data['whatsapp_phone'] ?? null) ? Phone::normalize($data['whatsapp_phone']) : null;
        if (filled($data['whatsapp_phone'] ?? null) && ! $phone) {
            throw ValidationException::withMessages(['whatsapp_phone' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.']);
        }
        if ($data['whatsapp_enabled'] && ! $phone && ! $user->phone) {
            throw ValidationException::withMessages(['whatsapp_phone' => 'Isi nomor WhatsApp untuk menampilkan tombol WhatsApp.']);
        }

        $user->ownerProfile()->updateOrCreate([], ['whatsapp_contact_enabled' => $data['whatsapp_enabled'], 'whatsapp_contact_phone' => $phone]);

        return back()->with('toast', ['type' => 'success', 'message' => $data['whatsapp_enabled'] ? 'Tombol WhatsApp ditampilkan di halaman kos Anda.' : 'Tombol WhatsApp disembunyikan. Pencari kos tetap bisa chat di Seatap.']);
    }

    public function updateBusiness(Request $request): RedirectResponse
    {
        $request->user()->ownerProfile()->updateOrCreate([], OnboardingController::validateBusiness($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Data usaha disimpan.']);
    }
}
