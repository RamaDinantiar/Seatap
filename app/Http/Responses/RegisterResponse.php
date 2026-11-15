<?php

namespace App\Http\Responses;

use App\Support\Otp;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RegisterResponse implements RegisterResponseContract
{
    public function __construct(private Otp $otp) {}

    public function toResponse($request): Response
    {
        $user = $request->user();

        // Fortify sudah memasukkan pengguna ke sesi. Akun baru belum boleh dipakai sebelum kontaknya terverifikasi:
        // keluarkan lagi, simpan id-nya hanya untuk proses OTP, lalu kirim kodenya.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('otp_user_id', $user->id);

        $this->otp->send($user);

        return redirect()->route('otp.show');
    }
}
