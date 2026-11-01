<?php

namespace App\Support\Ops;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Pemeriksaan kesehatan untuk GET /up (dipanggil uptime monitor / load balancer tiap menit).
 * Gagal = HTTP 500, sehingga pemantau langsung memberi tahu tim. Penjadwal & antrean hanya diperiksa di produksi,
 * karena di laptop pengembang keduanya memang sering tidak dijalankan.
 */
class HealthCheck
{
    public const SCHEDULER_HEARTBEAT = 'ops:heartbeat:scheduler';

    /** Penjadwal menulis detak setiap menit; lebih dari ini tanpa detak = cron mati. */
    public const SCHEDULER_STALE_MINUTES = 5;

    /** Job tertua yang belum diambil worker lebih lama dari ini = worker antrean mati atau kewalahan. */
    public const QUEUE_STALE_MINUTES = 15;

    /** @return array<string, string> hasil per komponen ("ok" atau pesan galat) */
    public function run(bool $strict): array
    {
        $results = [];

        foreach ([
            'database' => fn () => DB::select('select 1'),
            'cache' => function () {
                $key = 'ops:health:'.Str::random(8);
                Cache::put($key, 'ok', 10);
                if (Cache::pull($key) !== 'ok') {
                    throw new RuntimeException('Cache tidak menyimpan nilai.');
                }
            },
            'storage' => function () {
                $disk = Storage::disk('local');
                $disk->put('.health', (string) now()->timestamp);
                $disk->delete('.health');
            },
            'scheduler' => function () use ($strict) {
                $last = Cache::get(self::SCHEDULER_HEARTBEAT);
                if ($strict && (! $last || time() - (int) $last > self::SCHEDULER_STALE_MINUTES * 60)) {
                    throw new RuntimeException('Penjadwal tidak berjalan (cron schedule:run mati).');
                }
            },
            'queue' => function () use ($strict) {
                if (! $strict || config('queue.default') !== 'database') {
                    return;
                }
                $oldest = DB::table((string) config('queue.connections.database.table', 'jobs'))->whereNull('reserved_at')->min('available_at');
                if ($oldest && time() - (int) $oldest > self::QUEUE_STALE_MINUTES * 60) {
                    throw new RuntimeException('Ada job antrean menunggu lebih dari '.self::QUEUE_STALE_MINUTES.' menit (worker mati?).');
                }
            },
        ] as $name => $check) {
            try {
                $check();
                $results[$name] = 'ok';
            } catch (\Throwable $e) {
                $results[$name] = $e->getMessage();
            }
        }

        return $results;
    }
}
