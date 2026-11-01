<?php

use App\Http\Middleware\EnsureAccountType;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoindexPrivatePages;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleAuthForms;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        $middleware->alias([
            'account' => EnsureAccountType::class,
        ]);

        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homeRoute());

        $middleware->web(append: [
            SecurityHeaders::class,
            NoindexPrivatePages::class,
            ThrottleAuthForms::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kirim galat ke Sentry bila SENTRY_LARAVEL_DSN diisi; tanpa DSN tidak melakukan apa-apa.
        Integration::handles($exceptions);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Batas percobaan masuk tercapai: tampilkan pesan di form, bukan halaman "429 Too Many Requests".
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->isMethod('post') || ! $request->is('login') || $request->expectsJson()) {
                return null;
            }

            $minutes = max(1, (int) ceil(((int) ($e->getHeaders()['Retry-After'] ?? 60)) / 60));

            return back()->withInput($request->only('login'))->withErrors([
                'login' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$minutes} menit.",
            ]);
        });
    })->create();
