<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/**
 * Permintaan link atur ulang untuk email yang tidak terdaftar dijawab sama persis dengan yang terdaftar. Bawaan
 * Fortify membalas "email tidak ditemukan", yang membocorkan email mana saja yang punya akun (PRD AUTH-01 KP5).
 * Halaman menampilkan pesan netral "Jika data ini terdaftar, link akan dikirim".
 */
class PasswordResetLinkRequestResponse implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        return back()->with('status', 'reset-link-requested');
    }
}
