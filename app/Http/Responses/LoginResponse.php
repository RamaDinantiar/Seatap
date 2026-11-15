<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/** Arahkan sesuai jenis akun, kecuali ada URL tujuan (PRD AUTH-02 KP1). */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        // Masuk pertama setelah verifikasi OTP: lengkapi data awal dulu (boleh dilewati).
        if ($request->session()->pull('fresh_signup') === $user->id) {
            return redirect()->route('onboarding');
        }

        return redirect()->intended($request->user()->homeRoute());
    }
}
