<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Otp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Verifikasi OTP email/WhatsApp setelah daftar, sebelum akun boleh masuk. Akun yang belum terverifikasi tidak
 * login: id-nya hanya disimpan di sesi (`otp_user_id`) selama proses ini.
 */
class VerificationController extends Controller
{
    public const PENDING = 'menunggu_verifikasi';

    public function __construct(private Otp $otp) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $verified = $user->status !== self::PENDING;

        if (! $verified) {
            $this->otp->ensureActive($user);
        }

        return Inertia::render('auth/verify', [
            'channel' => Otp::channel($user),
            'destination' => Otp::maskedDestination($user),
            'length' => Otp::LENGTH,
            'verified' => $verified,
            'demoCode' => $verified ? null : $this->otp->localCode($user),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $data = $request->validate(['code' => ['required', 'digits:'.Otp::LENGTH]], [
            'code.required' => 'Masukkan kode verifikasi.',
            'code.digits' => 'Kode terdiri dari '.Otp::LENGTH.' angka.',
        ]);

        if ($user->status !== self::PENDING) {
            return back();
        }

        $result = $this->otp->verify($user, $data['code']);

        if (! $result['ok']) {
            return back()->withErrors(['code' => $result['message']]);
        }

        $user->forceFill([
            'status' => 'aktif',
            Otp::channel($user) === 'email' ? 'email_verified_at' : 'phone_verified_at' => now(),
        ])->save();

        // Dibaca halaman masuk (pesan sukses) dan LoginResponse (akun baru → lengkapi data awal).
        $request->session()->put('verified_notice', 'Akun Anda sudah terverifikasi. Silakan masuk.');
        $request->session()->put('fresh_signup', $user->id);

        return back();
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user || $user->status !== self::PENDING) {
            return redirect()->route('login');
        }

        if (! $this->otp->send($user, $wait)) {
            return back()->withErrors(['resend' => "Tunggu {$wait} detik sebelum meminta kode baru."]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => 'Kode baru sudah dikirim.']);
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('otp_user_id');
        $user = is_string($id) ? User::find($id) : null;

        return $user && ! $user->isBlocked() ? $user : null;
    }
}
