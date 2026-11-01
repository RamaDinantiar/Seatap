<?php

namespace App\Notifications;

use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Antrean keluar pesan WhatsApp berbasis template Meta (TRD 10).
 *
 * BSP belum tersambung: pesan hanya dicatat di `notification_logs` berstatus `antre`. Pengirim BSP nanti
 * cukup mengambil baris `antre`, mengirimnya, lalu memperbarui status dari webhook BSP.
 */
class WhatsAppOutbox
{
    /**
     * @param  list<string|int>  $params  isian template berurutan ({{1}}, {{2}}, …)
     * @return bool false bila pesan dengan `$dedupeKey` yang sama sudah pernah diantrekan
     */
    public function queue(User $user, string $template, array $params, ?Model $related = null, ?string $dedupeKey = null): bool
    {
        // Savepoint: bila kunci dedupe bentrok, hanya sisipan ini yang dibatalkan. Tanpa savepoint, PostgreSQL
        // membatalkan seluruh transaksi pemanggil (mis. pelunasan pembayaran) begitu satu perintah gagal.
        try {
            DB::transaction(fn () => NotificationLog::create([
                'user_id' => $user->id,
                'channel' => 'whatsapp',
                'template' => $template,
                'destination' => $user->phone,
                'related_type' => $related ? class_basename($related) : null,
                'related_id' => $related?->getKey(),
                'dedupe_key' => $dedupeKey,
                'params' => $params,
                'status' => $user->phone ? 'antre' : 'gagal',
                'error' => $user->phone ? null : 'Pengguna tidak punya nomor WhatsApp.',
            ]));

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
