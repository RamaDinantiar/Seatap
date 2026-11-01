<?php

namespace App\Actions\Tenancy;

use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Room;
use App\Models\Tenancy;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan status penghunian berdasarkan tanggal (App Flow 6.3), dijalankan harian:
 * penghunian yang tanggal berakhirnya tiba → Berakhir (kamar Tersedia bila tidak ada penghunian lain),
 * penghunian Akan datang yang tanggal mulainya tiba → Aktif (kamar Terisi). Aman dijalankan ulang.
 */
class SyncTenancyStatuses
{
    /** @return array{ended: int, started: int} */
    public function handle(): array
    {
        $ended = 0;
        $started = 0;

        Tenancy::where('status', '!=', TenancyStatus::Berakhir)->whereNotNull('end_date')->whereDate('end_date', '<=', today())
            ->pluck('id')->each(function (string $id) use (&$ended) {
                DB::transaction(function () use ($id, &$ended) {
                    $tenancy = Tenancy::query()->lockForUpdate()->find($id);

                    if (! $tenancy || $tenancy->status === TenancyStatus::Berakhir) {
                        return;
                    }

                    $tenancy->update(['status' => TenancyStatus::Berakhir, 'ended_at' => now()]);
                    $ended++;

                    $occupied = Tenancy::where('room_id', $tenancy->room_id)->where('status', '!=', TenancyStatus::Berakhir)->exists();

                    if (! $occupied) {
                        Room::whereKey($tenancy->room_id)->first()?->update(['status' => RoomStatus::Tersedia]);
                    }
                });
            });

        Tenancy::where('status', TenancyStatus::AkanDatang)->whereDate('start_date', '<=', today())
            ->pluck('id')->each(function (string $id) use (&$started) {
                DB::transaction(function () use ($id, &$started) {
                    $tenancy = Tenancy::query()->lockForUpdate()->find($id);

                    if (! $tenancy || $tenancy->status !== TenancyStatus::AkanDatang) {
                        return;
                    }

                    $tenancy->update(['status' => TenancyStatus::Aktif]);
                    Room::whereKey($tenancy->room_id)->first()?->update(['status' => RoomStatus::Terisi]);
                    $started++;
                });
            });

        return ['ended' => $ended, 'started' => $started];
    }
}
