<?php

namespace App\Actions\Rental;

use App\Actions\Billing\CreateInvoice;
use App\Enums\ApplicationStatus;
use App\Enums\InvoiceType;
use App\Enums\RoomStatus;
use App\Models\Invoice;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Support\BillingCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pemilik menyetujui pengajuan: pilih kamar, kamar Dipesan, terbitkan tagihan pertama (PRD SEWA-02). */
class ApproveApplication
{
    public function __construct(private CreateInvoice $createInvoice) {}

    public function handle(RentalApplication $application, Room $room, int $holdHours): Invoice
    {
        return DB::transaction(function () use ($application, $room, $holdHours) {
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);

            if ($room->status !== RoomStatus::Tersedia || $room->room_type_id !== $application->room_type_id) {
                throw ValidationException::withMessages(['room_id' => 'Kamar ini sudah tidak tersedia. Silakan pilih kamar lain.']);
            }

            $deadline = now()->addHours($holdHours);
            $cycle = $application->billing_cycle_months;
            $start = $application->move_in_date;

            $items = [[
                'kind' => 'sewa',
                'description' => sprintf('Sewa Kamar %s, %s – %s', $room->number,
                    $start->translatedFormat('j M Y'), BillingCalendar::periodEnd($start, $start->day, $cycle)->translatedFormat('j M Y')),
                'unit_amount' => $application->quoted_rent_amount,
            ]];

            if ($application->quoted_deposit_amount > 0) {
                $items[] = ['kind' => 'deposit', 'description' => 'Deposit', 'unit_amount' => $application->quoted_deposit_amount];
            }

            $invoice = $this->createInvoice->handle(InvoiceType::Pertama, $application->applicant, $room, $items, $deadline->copy(), [
                'application_id' => $application->id,
                'period_start' => $start,
                'period_end' => BillingCalendar::periodEnd($start, $start->day, $cycle),
                'payable_until' => $deadline,
            ]);

            $room->update(['status' => RoomStatus::Dipesan]);

            $application->update([
                'status' => ApplicationStatus::Disetujui,
                'room_id' => $room->id,
                'responded_at' => now(),
                'payment_deadline_at' => $deadline,
                'first_invoice_id' => $invoice->id,
            ]);

            return $invoice;
        });
    }
}
