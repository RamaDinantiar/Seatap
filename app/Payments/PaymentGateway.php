<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;

/**
 * Kontrak gateway pembayaran. Produksi memakai Xendit Invoice API + xenPlatform
 * (header for-user-id = sub-akun pemilik). Lokal memakai SimulatedGateway.
 */
interface PaymentGateway
{
    /** Buat checkout untuk tagihan dan kembalikan Payment berstatus pending dengan checkout_url. */
    public function createCheckout(Invoice $invoice, Payment $payment): Payment;

    /**
     * Ambil status terbaru langsung dari penyedia (dipakai worker webhook & rekonsiliasi, TRD 7.5–7.6).
     * Kembalikan null bila penyedia tidak punya API status (simulasi lokal).
     *
     * @return array{status: string, amount: int, method: ?string}|null
     */
    public function retrieve(Payment $payment): ?array;
}
