<?php

namespace App\Actions\Billing;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payments\PaymentGateway;

/** Pembayaran pending > 30 menit dicocokkan ke penyedia bila webhook terlewat (TRD 7.6). */
class ReconcilePendingPayments
{
    public function __construct(private PaymentGateway $gateway, private ApplyGatewayStatus $apply) {}

    /** @return int jumlah pembayaran yang statusnya berubah */
    public function handle(): int
    {
        $changed = 0;

        Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->where('channel', 'online')
            ->where('created_at', '<', now()->subMinutes(30))
            ->each(function (Payment $payment) use (&$changed) {
                $remote = $this->gateway->retrieve($payment);

                if ($remote) {
                    $this->apply->handle($payment, $remote);
                    $changed += (int) ($payment->fresh()?->status !== PaymentStatus::Pending);
                }
            });

        return $changed;
    }
}
