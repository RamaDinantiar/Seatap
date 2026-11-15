<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuthPageController extends Controller
{
    public function login(Request $request): Response
    {
        // Proses OTP selesai begitu pengguna sampai di halaman masuk.
        $request->session()->forget('otp_user_id');

        return Inertia::render('auth/login', [
            'status' => $request->session()->get('status') ?? $request->session()->pull('verified_notice'),
            'demo' => app()->isLocal(),
        ]);
    }

    public function register(Request $request): Response
    {
        return Inertia::render('auth/register', [
            'role' => $request->query('peran') === 'pemilik' ? 'pemilik' : 'penyewa',
        ]);
    }

    public function forgotPassword(Request $request): Response
    {
        return Inertia::render('auth/forgot-password', ['status' => $request->session()->get('status')]);
    }

    public function resetPassword(Request $request, string $token): Response
    {
        return Inertia::render('auth/reset-password', ['email' => $request->query('email'), 'token' => $token]);
    }

    public function confirmPassword(): Response
    {
        return Inertia::render('auth/confirm-password');
    }
}
