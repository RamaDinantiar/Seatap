<?php

namespace App\Actions\Rental;

use App\Enums\ApplicationStatus;
use App\Enums\DepositStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Invoice;
use App\Models\RentalApplication;
use App\Models\Tenancy;
use App\Support\BillingCalendar;

/** Tagihan pertama lunas → penghunian dibuat dan kamar Terisi (PRD SEWA-03 KP1). */
class ActivateTenancyFromInvoice
{
    public function handle(Invoice $invoice): ?Tenancy
    {
        $application = RentalApplication::find($invoice->application_id);

        if (! $application || $application->tenancy_id) {
            return null;
        }

        $start = $application->move_in_date;
        $cycle = $application->billing_cycle_months;

        $tenancy = Tenancy::create([
            'owner_id' => $application->owner_id,
            'property_id' => $application->property_id,
            'room_id' => $application->room_id,
            'tenant_id' => $application->applicant_id,
            'source' => 'pengajuan',
            'application_id' => $application->id,
            'start_date' => $start,
            'status' => $start->isFuture() ? TenancyStatus::AkanDatang : TenancyStatus::Aktif,
            'rent_amount' => intdiv($application->quoted_rent_amount, $cycle),
            'billing_cycle_months' => $cycle,
            'cycle_amount' => $application->quoted_rent_amount,
            'billing_day' => $start->day,
            'next_period_start' => BillingCalendar::nextStart($start, $start->day, $cycle),
            'deposit_amount' => $application->quoted_deposit_amount,
            'deposit_status' => $application->quoted_deposit_amount > 0 ? DepositStatus::Dibayar : DepositStatus::TidakAda,
        ]);

        $application->update(['status' => ApplicationStatus::Selesai, 'tenancy_id' => $tenancy->id]);
        $invoice->update(['tenancy_id' => $tenancy->id]);
        $application->room->update(['status' => RoomStatus::Terisi]);

        return $tenancy;
    }
}
