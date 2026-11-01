<?php

namespace App\Http\Controllers\Auth;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Aktivasi akun penghuni dari link undangan (PRD AUTH-04 KP2, App Flow 2.3).
 *
 * Link dikirim ke nomor WhatsApp penghuni, jadi membuka link dianggap bukti kepemilikan nomor sampai
 * verifikasi OTP WhatsApp tersambung. Penghuni cukup membuat kata sandi.
 */
class InvitationController extends Controller
{
    use PasswordValidationRules;

    public function show(string $token): Response
    {
        $invitation = Invitation::findByToken($token);
        $invitation?->load(['user', 'tenancy.room', 'tenancy.property']);

        return Inertia::render('auth/invitation', [
            'token' => $token,
            'state' => match (true) {
                ! $invitation => 'tidak_ditemukan',
                (bool) $invitation->accepted_at => 'sudah_aktif',
                ! $invitation->isUsable() => 'kedaluwarsa',
                default => 'aktif',
            },
            'invitation' => $invitation?->isUsable() ? [
                'name' => $invitation->user->name,
                'phone_masked' => Phone::mask($invitation->user->phone),
                'property' => $invitation->tenancy->property->name,
                'room' => $invitation->tenancy->room->number,
                'start_date' => $invitation->tenancy->start_date->toDateString(),
            ] : null,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = Invitation::findByToken($token);
        abort_unless($invitation && $invitation->isUsable(), 410);

        $data = $request->validate(['password' => $this->passwordRules(), 'terms' => ['accepted']], [
            'terms.accepted' => 'Centang persetujuan Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.',
        ], ['password' => 'kata sandi']);

        DB::transaction(function () use ($invitation, $data) {
            $invitation->user->update([
                'password' => $data['password'],
                'status' => 'aktif',
                'phone_verified_at' => now(),
            ]);
            $invitation->user->recordConsent();
            $invitation->update(['accepted_at' => now()]);
        });

        Auth::login($invitation->user);
        $request->session()->regenerate();

        return redirect()->route('tenant.home')->with('toast', ['type' => 'success', 'message' => 'Akun Anda aktif. Selamat datang di Seatap!']);
    }
}
