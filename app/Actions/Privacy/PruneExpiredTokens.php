<?php

namespace App\Actions\Privacy;

use App\Models\Invitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Bersih-bersih harian 04.00 WIB (TRD 8 `PruneExpiredTokens`). Aman dijalankan ulang.
 *
 * - Undangan penghuni yang kedaluwarsa > 30 hari dan tidak pernah dipakai (30 hari jeda agar link lama
 *   masih menampilkan pesan "kedaluwarsa, minta link baru" alih-alih "tidak valid").
 * - Token reset kata sandi yang kedaluwarsa.
 * - Sesi login yang sudah tidak aktif melewati batas umur sesi.
 * - Notifikasi di aplikasi yang sudah dibaca > 90 hari.
 * - Sisa folder sementara unggahan foto > 1 hari.
 *
 * @return array<string, int>
 */
class PruneExpiredTokens
{
    public const INVITATION_GRACE_DAYS = 30;

    public const READ_NOTIFICATION_DAYS = 90;

    /** @return array<string, int> jumlah baris/berkas yang dihapus per jenis */
    public function handle(): array
    {
        $result = [];

        $result['undangan'] = Invitation::whereNull('accepted_at')
            ->where('expires_at', '<', now()->subDays(self::INVITATION_GRACE_DAYS))->delete();

        $expire = (int) config('auth.passwords.users.expire', 60);
        $result['token_reset_sandi'] = DB::table('password_reset_tokens')->where('created_at', '<', now()->subMinutes($expire))->delete();

        $result['sesi'] = config('session.driver') === 'database'
            ? DB::table((string) config('session.table', 'sessions'))->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())->delete()
            : 0;

        $result['notifikasi_dibaca'] = DB::table('notifications')->whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays(self::READ_NOTIFICATION_DAYS))->delete();

        $result['folder_sementara'] = 0;
        foreach (File::isDirectory(storage_path('app/tmp')) ? File::directories(storage_path('app/tmp')) : [] as $dir) {
            if (File::lastModified($dir) < now()->subDay()->getTimestamp()) {
                File::deleteDirectory($dir);
                $result['folder_sementara']++;
            }
        }

        // Entri cache database yang sudah kedaluwarsa (mis. pratinjau impor penghuni).
        if (config('cache.default') === 'database') {
            $result['cache'] = DB::table((string) config('cache.stores.database.table', 'cache'))->where('expiration', '<', now()->getTimestamp())->delete();
        }

        return $result;
    }
}
