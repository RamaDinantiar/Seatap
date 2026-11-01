<?php

namespace App\Actions\Tenancy;

use App\Enums\TenancyStatus;
use App\Models\Tenancy;
use App\Models\TenancyRateChange;
use App\Models\User;
use App\Support\BillingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Ubah tarif penghunian mulai periode tagihan tertentu (PRD OWN-PROP KP6, Implementation Plan 6.1).
 * Hanya periode yang tagihannya belum terbit yang bisa dipilih, sehingga tagihan yang sudah dikirim tidak berubah diam-diam.
 */
class ChangeTenancyRate
{
    public function handle(Tenancy $tenancy, int $rentAmount, CarbonImmutable $effectiveFrom, User $by): TenancyRateChange
    {
        if ($tenancy->status === TenancyStatus::Berakhir) {
            throw ValidationException::withMessages(['rent_amount' => 'Penghunian ini sudah berakhir.']);
        }

        if (! collect(self::effectiveOptions($tenancy))->contains(fn ($d) => $d->equalTo($effectiveFrom))) {
            throw ValidationException::withMessages(['effective_from' => 'Pilih periode mulai berlaku dari daftar.']);
        }

        return TenancyRateChange::updateOrCreate(
            ['tenancy_id' => $tenancy->id, 'effective_from' => $effectiveFrom->toDateString()],
            ['rent_amount' => $rentAmount, 'cycle_amount' => $rentAmount * $tenancy->billing_cycle_months, 'created_by' => $by->id],
        );
    }

    /**
     * Enam periode berikutnya yang tagihannya belum terbit, tidak melewati tanggal berakhir sewa.
     *
     * @return list<CarbonImmutable>
     */
    public static function effectiveOptions(Tenancy $tenancy): array
    {
        $starts = BillingCalendar::starts($tenancy->next_period_start, $tenancy->billing_day, $tenancy->billing_cycle_months, 6);

        return array_values(array_filter($starts, fn ($d) => ! $tenancy->end_date || $d->lte($tenancy->end_date)));
    }
}
