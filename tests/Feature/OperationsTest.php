<?php

namespace Tests\Feature;

use App\Support\Ops\HealthCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Kesiapan operasional: health check /up dan jadwal cadangan. */
class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_passes_when_everything_runs(): void
    {
        $this->get('/up')->assertOk();

        Cache::forever(HealthCheck::SCHEDULER_HEARTBEAT, now()->timestamp);
        $this->assertSame(['database' => 'ok', 'cache' => 'ok', 'storage' => 'ok', 'scheduler' => 'ok', 'queue' => 'ok'], app(HealthCheck::class)->run(strict: true));
    }

    public function test_production_health_check_fails_when_scheduler_or_queue_worker_is_down(): void
    {
        $results = app(HealthCheck::class)->run(strict: true);
        $this->assertStringContainsString('Penjadwal tidak berjalan', $results['scheduler']);

        Cache::forever(HealthCheck::SCHEDULER_HEARTBEAT, now()->timestamp);
        config(['queue.default' => 'database']);
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subMinutes(20)->timestamp, 'created_at' => now()->subMinutes(20)->timestamp]);

        $results = app(HealthCheck::class)->run(strict: true);
        $this->assertSame('ok', $results['scheduler']);
        $this->assertStringContainsString('worker mati', $results['queue']);

        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/up')->assertStatus(500);
    }

    public function test_backups_and_heartbeat_are_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('backup:run')->expectsOutputToContain('ops:heartbeat')->assertSuccessful();
    }
}
