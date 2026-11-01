<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/** Arahkan sesuai jenis akun, kecuali ada URL tujuan (PRD AUTH-02 KP1). */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        $request->user()->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended($request->user()->homeRoute());
    }
}
