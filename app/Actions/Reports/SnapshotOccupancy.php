<?php

namespace App\Actions\Reports;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Simpan jumlah kamar per status per properti untuk laporan okupansi (TRD 8, Backend Schema 4.9).
 * Dijalankan 23.55 WIB; menjalankan ulang di hari yang sama menimpa angka hari itu.
 */
class SnapshotOccupancy
{
    /** @return int jumlah properti yang dicatat */
    public function handle(?CarbonInterface $date = null): int
    {
        $date = ($date ?? today())->toDateString();

        $counts = Room::query()
            ->selectRaw('property_id, status, count(*) as total')
            ->groupBy('property_id', 'status')
            ->get()
            ->groupBy('property_id');

        $rows = Property::query()->pluck('id')->map(function (string $id) use ($counts, $date) {
            $byStatus = ($counts[$id] ?? collect())->mapWithKeys(fn ($r) => [$r->status->value => (int) $r->total]);

            return [
                'property_id' => $id,
                'snapshot_date' => $date,
                'total_rooms' => (int) $byStatus->sum(),
                'available_rooms' => $byStatus[RoomStatus::Tersedia->value] ?? 0,
                'reserved_rooms' => $byStatus[RoomStatus::Dipesan->value] ?? 0,
                'occupied_rooms' => $byStatus[RoomStatus::Terisi->value] ?? 0,
                'maintenance_rooms' => $byStatus[RoomStatus::Maintenance->value] ?? 0,
            ];
        })->all();

        DB::table('occupancy_snapshots')->upsert($rows, ['property_id', 'snapshot_date'],
            ['total_rooms', 'available_rooms', 'reserved_rooms', 'occupied_rooms', 'maintenance_rooms']);

        return count($rows);
    }
}
