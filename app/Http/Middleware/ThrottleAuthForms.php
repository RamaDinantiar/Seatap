<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batas percobaan untuk form Fortify yang tidak punya limiter bawaan:
 * daftar akun (spam akun), lupa kata sandi (spam email ke korban), reset & konfirmasi kata sandi (tebak token/sandi).
 * Login sudah dibatasi limiter `login` di FortifyServiceProvider.
 */
class ThrottleAuthForms
{
    /** path => [maks percobaan, per menit] */
    private const LIMITS = [
        'register' => [5, 10],
        'forgot-password' => [5, 15],
        'reset-password' => [10, 15],
        'user/confirm-password' => [5, 5],
    ];

    /** Field tempat pesan ditampilkan di masing-masing halaman. */
    private const ERROR_FIELD = [
        'register' => 'contact',
        'forgot-password' => 'email',
        'reset-password' => 'email',
        'user/confirm-password' => 'password',
    ];

    public function __construct(private RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! isset(self::LIMITS[$request->path()])) {
            return $next($request);
        }

        [$max, $minutes] = self::LIMITS[$request->path()];
        $key = 'auth-form|'.$request->path().'|'.($request->user()->id ?? $request->ip());
        $byTarget = $request->path() === 'forgot-password' ? 'auth-form|reset-target|'.Str::lower((string) $request->input('email')) : null;

        foreach (array_filter([$key, $byTarget]) as $k) {
            if ($this->limiter->tooManyAttempts($k, $max)) {
                $wait = (int) ceil($this->limiter->availableIn($k) / 60);

                return back()->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors([self::ERROR_FIELD[$request->path()] => "Terlalu banyak percobaan. Coba lagi dalam {$wait} menit."]);
            }
        }

        foreach (array_filter([$key, $byTarget]) as $k) {
            $this->limiter->hit($k, $minutes * 60);
        }

        return $next($request);
    }
}
