<?php

namespace App\Actions\Rental;

use App\Enums\ApplicationStatus;
use App\Models\RentalApplication;

/** Pengajuan yang tidak ditanggapi pemilik sampai `response_deadline_at` (72 jam) → Kedaluwarsa (TRD 8). */
class ExpireStaleApplications
{
    /** @return int jumlah pengajuan yang kedaluwarsa */
    public function handle(): int
    {
        // Satu UPDATE bersyarat: pengajuan yang baru saja disetujui tidak lagi `diajukan` sehingga tidak tersentuh.
        return RentalApplication::query()
            ->where('status', ApplicationStatus::Diajukan)
            ->where('response_deadline_at', '<', now())
            ->update(['status' => ApplicationStatus::Kedaluwarsa, 'updated_at' => now()]);
    }
}
