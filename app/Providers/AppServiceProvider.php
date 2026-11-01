<?php

namespace App\Providers;

use App\Payments\PaymentGateway;
use App\Payments\SimulatedGateway;
use App\Payments\Xendit\XenditClient;
use App\Payments\XenditGateway;
use App\Support\Ops\HealthCheck;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Xendit dipakai otomatis begitu XENDIT_SECRET_KEY terisi; tanpa kunci, pembayaran disimulasikan.
        $this->app->bind(XenditClient::class, fn () => XenditClient::fromConfig());
        $this->app->bind(PaymentGateway::class, fn ($app) => config('services.xendit.secret_key')
            ? $app->make(XenditGateway::class)
            : $app->make(SimulatedGateway::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Halaman dirender di server (SSR), jadi JS hanya untuk interaksi. Prioritas rendah membuat gambar LCP
        // tidak antre di belakang puluhan chunk JS di koneksi lambat (TRD 14: LCP ≤ 2,5 detik).
        Vite::usePreloadTagAttributes(['fetchpriority' => 'low']);

        $this->configureOperations();
    }

    /** Pemantauan operasional: health check /up dan peringatan job antrean yang gagal. */
    protected function configureOperations(): void
    {
        // GET /up memicu DiagnosingHealth; melempar exception membuat /up membalas 500 sehingga uptime monitor berbunyi.
        Event::listen(DiagnosingHealth::class, function () {
            $failed = array_filter(app(HealthCheck::class)->run(app()->isProduction()), fn ($r) => $r !== 'ok');

            if ($failed) {
                Log::critical('Health check gagal', $failed);

                throw new RuntimeException('Health check gagal: '.implode('; ', array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($failed), $failed)));
            }
        });

        // Job gagal (mis. notifikasi, webhook pembayaran) tidak boleh hilang diam-diam.
        Queue::failing(function (JobFailed $event) {
            Log::critical('Job antrean gagal', [
                'job' => $event->job->resolveName(),
                'queue' => $event->job->getQueue(),
                'error' => $event->exception->getMessage(),
            ]);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        CarbonImmutable::setLocale('id');

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Minimal 8 karakter, berisi huruf dan angka (PRD AUTH-01 KP2).
        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers(),
        );
    }
}
