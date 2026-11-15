<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\AccountType;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasswordResetLinkRequestResponse;
use App\Http\Responses\RegisterResponse;
use App\Models\User;
use App\Support\Otp;
use App\Support\Phone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
        // bind (bukan singleton): Fortify membuatnya dengan parameter `status`.
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkRequestResponse::class);
    }

    public function boot(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        // Kolom masuk menerima email atau nomor WhatsApp (TRD 5.1).
        Fortify::authenticateUsing(function (Request $request) {
            $login = trim((string) $request->input('login'));
            $password = (string) $request->input('password');

            // Nomor yang tidak valid TIDAK boleh menjadi where('phone', null): itu akan mencocokkan akun tanpa nomor HP.
            $phone = Phone::looksLikePhone($login) ? Phone::normalize($login) : null;
            $user = match (true) {
                $phone !== null => User::where('phone', $phone)->first(),
                $login !== '' && ! Phone::looksLikePhone($login) => User::where('email', Str::lower($login))->first(),
                default => null,
            };

            // Tetap hitung hash walau akun tidak ada, agar waktu respons tidak membocorkan akun mana yang terdaftar.
            $valid = Hash::check($password, $user?->password ?: self::dummyHash());

            if ($user && $user->password && $user->status !== 'diblokir' && $valid) {
                // Admin wajib masuk lewat /admin/login agar melewati verifikasi 2FA (TRD 5.3).
                if ($user->account_type === AccountType::Admin) {
                    throw ValidationException::withMessages(['login' => 'Akun admin masuk lewat halaman /admin.']);
                }

                // Belum verifikasi OTP: tidak boleh masuk. Lanjutkan ke halaman kode (kode baru dikirim bila yang lama habis).
                if ($user->status === VerificationController::PENDING) {
                    $request->session()->put('otp_user_id', $user->id);
                    app(Otp::class)->ensureActive($user);

                    throw ValidationException::withMessages(['login' => 'Akun Anda belum terverifikasi. Masukkan kode yang kami kirim.'])
                        ->redirectTo(route('otp.show'));
                }

                return $user;
            }

            return null;
        });

        // 5 percobaan gagal per 15 menit per akun + IP (PRD AUTH-02 KP3).
        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower((string) $request->input('login')).'|'.$request->ip());

            // 5 percobaan / 15 menit (PRD AUTH); bisa dinaikkan hanya untuk uji end-to-end lewat LOGIN_MAX_ATTEMPTS.
            return [
                Limit::perMinutes(15, (int) config('auth.login_max_attempts', 5))->by($key),
                // Batas per akun dari IP mana pun, agar tebakan kata sandi tidak bisa disebar ke banyak IP.
                Limit::perHour(max(20, (int) config('auth.login_max_attempts', 5)))->by('akun|'.Str::lower((string) $request->input('login'))),
            ];
        });
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('seatap-dummy-password');
    }
}
