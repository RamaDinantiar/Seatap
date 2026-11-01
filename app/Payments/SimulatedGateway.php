<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;

/** Gateway simulasi untuk pengembangan: checkout diarahkan ke halaman simulasi lokal. */
class SimulatedGateway implements PaymentGateway
{
    public function createCheckout(Invoice $invoice, Payment $payment): Payment
    {
        // Pembayaran simulasi melunasi tagihan tanpa uang sungguhan: tidak boleh pernah aktif di produksi.
        if (app()->isProduction()) {
            throw new PaymentUnavailableException('Pembayaran online belum tersedia. Silakan bayar langsung ke pemilik kos.');
        }

        $payment->update([
            'provider' => 'simulasi',
            'provider_invoice_id' => 'sim_'.$payment->id,
            'checkout_url' => route('pay.simulate', $payment),
            'expires_at' => now()->addDay(),
        ]);

        return $payment;
    }

    /** Simulasi tidak punya API status; event webhook simulasi dipercaya apa adanya. */
    public function retrieve(Payment $payment): ?array
    {
        return null;
    }
}
