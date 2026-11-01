<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Membatasi area berdasarkan users.account_type (TRD 5.2). */
class EnsureAccountType
{
    /** `account:pemilik` atau beberapa jenis sekaligus: `account:penyewa,pemilik`. */
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        // Akun yang diblokir admin langsung keluar dari sesi yang masih berjalan (PRD ADM-04).
        if ($user?->isBlocked()) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('toast', ['type' => 'error', 'message' => 'Akun Anda diblokir. Hubungi Seatap bila menurut Anda ini keliru.']);
        }

        if (! $user || ! in_array($user->account_type->value, $types, true)) {
            return $user ? redirect($user->homeRoute()) : redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
