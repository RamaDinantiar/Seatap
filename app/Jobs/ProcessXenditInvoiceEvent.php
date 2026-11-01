<?php

namespace App\Jobs;

use App\Actions\Billing\ApplyGatewayStatus;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Payments\PaymentGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Proses event webhook invoice Xendit di antrean `payments` (TRD 7.5). */
class ProcessXenditInvoiceEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $eventId)
    {
        $this->onQueue('payments');
    }

    public function handle(PaymentGateway $gateway, ApplyGatewayStatus $apply): void
    {
        $event = PaymentWebhookEvent::findOrFail($this->eventId);

        if ($event->processed_at) {
            return;
        }

        $payload = $event->payload;
        $payment = Payment::query()->whereKey((string) ($payload['external_id'] ?? ''))->first();

        if ($payment) {
            // Selalu verifikasi ulang ke penyedia; payload hanya dipakai bila penyedia tidak punya API status.
            $apply->handle($payment, $gateway->retrieve($payment) ?? [
                'status' => (string) ($payload['status'] ?? ''),
                'amount' => (int) ($payload['paid_amount'] ?? $payload['amount'] ?? 0),
                'method' => $payload['payment_channel'] ?? $payload['payment_method'] ?? null,
            ]);
        }

        $event->update(['processed_at' => now()]);
    }
}
