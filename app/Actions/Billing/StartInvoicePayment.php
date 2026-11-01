<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;

/** Buat atau pakai ulang pembayaran pending (PRD PAY-01 KP5, TRD 7.3). */
class StartInvoicePayment
{
    public function __construct(private PaymentGateway $gateway) {}

    public function handle(Invoice $invoice): Payment
    {
        return DB::transaction(function () use ($invoice) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            $pending = $invoice->payments()
                ->where('status', PaymentStatus::Pending)
                ->where('expires_at', '>', now())
                ->first();

            if ($pending) {
                return $pending;
            }

            $payment = $invoice->payments()->create([
                'owner_id' => $invoice->owner_id,
                'channel' => 'online',
                'amount' => $invoice->total_amount,
                'status' => PaymentStatus::Pending,
            ]);

            $invoice->update(['status' => InvoiceStatus::Pending]);

            return $this->gateway->createCheckout($invoice, $payment);
        });
    }
}
