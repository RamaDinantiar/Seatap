<?php

namespace App\Actions\Billing;

use App\Actions\Rental\ActivateTenancyFromInvoice;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\OwnerAlerts;
use Illuminate\Support\Facades\DB;

class MarkInvoicePaid
{
    public function __construct(private ActivateTenancyFromInvoice $activateTenancy, private OwnerAlerts $alerts) {}

    /** Tandai lunas dari pembayaran online yang sudah terverifikasi gateway. */
    public function fromPayment(Payment $payment, string $method): Invoice
    {
        return DB::transaction(function () use ($payment, $method) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);

            // Transisi hanya maju: event ganda atau terlambat diabaikan (TRD 7.5).
            if ($invoice->status === InvoiceStatus::Lunas) {
                return $invoice;
            }

            $payment->update(['status' => PaymentStatus::Berhasil, 'method' => $method, 'paid_at' => now()]);
            $invoice->update(['status' => InvoiceStatus::Lunas, 'paid_at' => now(), 'paid_via' => 'online']);

            $this->afterPaid($invoice);
            $this->alerts->paymentReceived($invoice);

            return $invoice;
        });
    }

    /** Lunas dibayar di luar sistem, catatan wajib (PRD OWN-INV-02 KP4). */
    public function manually(Invoice $invoice, User $recordedBy, string $note): Invoice
    {
        return DB::transaction(function () use ($invoice, $recordedBy, $note) {
            $invoice->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Kedaluwarsa]);

            $invoice->payments()->create([
                'owner_id' => $invoice->owner_id,
                'channel' => 'manual',
                'amount' => $invoice->total_amount,
                'status' => PaymentStatus::Berhasil,
                'paid_at' => now(),
                'recorded_by' => $recordedBy->id,
                'method' => 'MANUAL',
            ]);

            $invoice->update([
                'status' => InvoiceStatus::Lunas,
                'paid_at' => now(),
                'paid_via' => 'manual',
                'manual_payment_note' => $note,
            ]);

            $this->afterPaid($invoice);

            return $invoice;
        });
    }

    private function afterPaid(Invoice $invoice): void
    {
        if ($invoice->type === InvoiceType::Pertama) {
            $this->activateTenancy->handle($invoice);
        }
    }
}
