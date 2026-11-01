<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Terapkan status dari penyedia pembayaran ke Payment & tagihan (dipakai webhook dan rekonsiliasi).
 *
 * Transisi hanya maju (TRD 7.5): EXPIRED setelah PAID diabaikan, PAID ganda diproses sekali,
 * dan nominal yang tidak cocok membuat pembayaran berstatus Perlu ditinjau tanpa melunasi tagihan.
 */
class ApplyGatewayStatus
{
    public function __construct(private MarkInvoicePaid $markPaid) {}

    /** @param array{status: string, amount: int, method: ?string} $remote */
    public function handle(Payment $payment, array $remote): void
    {
        DB::transaction(function () use ($payment, $remote) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::Pending) {
                return;
            }

            match (strtoupper($remote['status'])) {
                'PAID', 'SETTLED' => $this->paid($payment, $remote),
                'EXPIRED' => $this->expired($payment),
                default => null,
            };
        });
    }

    /** @param array{status: string, amount: int, method: ?string} $remote */
    private function paid(Payment $payment, array $remote): void
    {
        if ($remote['amount'] !== $payment->amount) {
            $payment->update(['status' => PaymentStatus::PerluDitinjau, 'failure_reason' => "Nominal diterima {$remote['amount']}, seharusnya {$payment->amount}"]);
            Log::warning('Nominal pembayaran tidak cocok', ['payment_id' => $payment->id, 'expected' => $payment->amount, 'received' => $remote['amount']]);

            return;
        }

        $this->markPaid->fromPayment($payment, $remote['method'] ?? 'ONLINE');
    }

    private function expired(Payment $payment): void
    {
        $payment->update(['status' => PaymentStatus::Kedaluwarsa]);
        $invoice = $payment->invoice;

        // Tagihan kembali bisa dibayar bila tidak ada percobaan lain yang masih berjalan.
        if ($invoice->status === InvoiceStatus::Pending && ! $invoice->payments()->where('status', PaymentStatus::Pending)->exists()) {
            $invoice->update(['status' => InvoiceStatus::BelumDibayar]);
        }
    }
}
