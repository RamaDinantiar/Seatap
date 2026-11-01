<?php

use App\Actions\Billing\GenerateTenancyInvoices;
use App\Actions\Billing\ReconcilePendingPayments;
use App\Actions\Notifications\NotifyEndingTenancies;
use App\Actions\Notifications\SendInvoiceReminders;
use App\Actions\Payments\OwnerPaymentAccount;
use App\Actions\Privacy\PruneExpiredTokens;
use App\Actions\Privacy\PurgePersonalData;
use App\Actions\Rental\ExpireStaleApplications;
use App\Actions\Rental\ExpireUnpaidFirstInvoices;
use App\Actions\Reports\SnapshotOccupancy;
use App\Actions\Tenancy\SyncTenancyStatuses;
use App\Models\RoomType;
use App\Notifications\OwnerAlerts;
use App\Support\ImageVariants;
use App\Support\Ops\HealthCheck;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Finder\SplFileInfo;

/*
| Tugas terjadwal (TRD 8). Semua aman dijalankan ulang; zona waktu Asia/Jakarta.
| Di server: satu cron `* * * * * php artisan schedule:run`.
*/
Artisan::command('seatap:generate-invoices', function (GenerateTenancyInvoices $generate) {
    $this->info($generate->forAll().' tagihan baru diterbitkan.');
})->purpose('Terbitkan tagihan sewa untuk periode yang dimulai 7 hari lagi');

Artisan::command('seatap:expire-first-invoices', function (ExpireUnpaidFirstInvoices $expire) {
    $this->info($expire->handle().' tagihan pertama kedaluwarsa.');
})->purpose('Tutup tagihan pertama yang lewat batas bayar dan kembalikan kamar ke Tersedia');

Artisan::command('seatap:reconcile-payments', function (ReconcilePendingPayments $reconcile) {
    $this->info($reconcile->handle().' pembayaran diperbarui dari penyedia.');
})->purpose('Cocokkan pembayaran pending dengan penyedia bila webhook terlewat');

Artisan::command('seatap:sync-sub-accounts', function (OwnerPaymentAccount $accounts) {
    $this->info($accounts->syncPending().' sub-akun pemilik berubah status.');
})->purpose('Perbarui status verifikasi sub-akun xenPlatform yang belum aktif');

Artisan::command('seatap:remind-owners', function (OwnerAlerts $alerts) {
    $this->info($alerts->remindUnanswered().' pengingat untuk pemilik.');
})->purpose('Ingatkan pemilik tentang pengajuan & keluhan yang belum ditanggapi 24 jam');

Artisan::command('seatap:prune-tokens', function (PruneExpiredTokens $prune) {
    foreach ($prune->handle() as $what => $count) {
        $this->line("{$what}: {$count}");
    }
})->purpose('Hapus undangan, token reset, sesi, dan file sementara yang kedaluwarsa');

Artisan::command('seatap:purge-personal-data', function (PurgePersonalData $purge) {
    foreach ($purge->handle() as $what => $count) {
        $this->line("{$what}: {$count}");
    }
})->purpose('Anonimkan data pribadi penghuni yang sewanya berakhir > 12 bulan (UU PDP)');

Artisan::command('seatap:sync-tenancies', function (SyncTenancyStatuses $sync) {
    $result = $sync->handle();
    $this->info("{$result['ended']} penghunian berakhir, {$result['started']} penghunian mulai aktif.");
})->purpose('Akhiri penghunian yang tanggal berakhirnya tiba dan aktifkan penghunian yang tanggal mulainya tiba');

Artisan::command('seatap:send-reminders', function (SendInvoiceReminders $send) {
    $this->info($send->handle().' pengingat tagihan diantrekan.');
})->purpose('Antrekan pengingat WhatsApp H-3, H-1, H0, H+1, H+3 untuk tagihan yang belum lunas');

Artisan::command('seatap:expire-applications', function (ExpireStaleApplications $expire) {
    $this->info($expire->handle().' pengajuan kedaluwarsa.');
})->purpose('Pengajuan tanpa tanggapan lebih dari 72 jam menjadi kedaluwarsa');

Artisan::command('seatap:notify-ending-tenancies', function (NotifyEndingTenancies $notify) {
    $this->info($notify->handle().' pemberitahuan sewa berakhir diantrekan.');
})->purpose('Beri tahu penghuni 30 dan 7 hari sebelum masa sewa berakhir');

Artisan::command('seatap:snapshot-occupancy', function (SnapshotOccupancy $snapshot) {
    $this->info($snapshot->handle().' properti dicatat.');
})->purpose('Simpan jumlah kamar per status per properti untuk laporan okupansi');

Artisan::command('seatap:recalculate-availability', function () {
    RoomType::query()->each(fn (RoomType $type) => $type->recalculateCounts());
    $this->info('Jumlah kamar tersedia per tipe dihitung ulang.');
})->purpose('Hitung ulang available_count dan total_count setiap tipe kamar');

Artisan::command('seatap:image-variants {--force : Tulis ulang varian yang sudah ada}', function () {
    $files = collect(File::allFiles(public_path('images')))->filter(fn (SplFileInfo $f): bool => preg_match('/\.(jpe?g|png)$/i', $f->getFilename()) === 1);
    $written = $files->sum(fn ($f) => ImageVariants::generate($f->getPathname(), (bool) $this->option('force')));
    $this->info("{$written} varian WebP ditulis dari {$files->count()} gambar.");
})->purpose('Buat varian WebP 320/768/1280/1920 untuk semua gambar di public/images');

Schedule::command('seatap:sync-tenancies')->dailyAt('00:05')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('seatap:generate-invoices')->dailyAt('00:30')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('seatap:expire-first-invoices')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('seatap:reconcile-payments')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('seatap:expire-applications')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('seatap:notify-ending-tenancies')->dailyAt('08:00')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('seatap:send-reminders')->dailyAt('09:00')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('seatap:snapshot-occupancy')->dailyAt('23:55')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
// Detak penjadwal untuk health check /up: bila cron mati, /up gagal dan pemantau memberi tahu.
Schedule::call(fn () => Cache::forever(HealthCheck::SCHEDULER_HEARTBEAT, now()->timestamp))->everyMinute()->name('ops:heartbeat')->onOneServer();

// Cadangan (TRD 12): bersihkan arsip lama, cadangkan database + unggahan, lalu periksa kesehatan cadangan.
Schedule::command('backup:clean')->dailyAt('00:45')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('backup:run')->dailyAt('01:00')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('backup:monitor')->dailyAt('08:30')->timezone('Asia/Jakarta')->onOneServer();
Schedule::command('seatap:prune-tokens')->dailyAt('04:00')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('seatap:purge-personal-data')->weeklyOn(0, '04:30')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('seatap:remind-owners')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('seatap:sync-sub-accounts')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('seatap:recalculate-availability')->dailyAt('03:00')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
