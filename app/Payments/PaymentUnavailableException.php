<?php

namespace App\Payments;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/** Pembayaran online tidak bisa dimulai (sub-akun pemilik belum aktif, Xendit sedang gangguan). Ditampilkan sebagai toast. */
class PaymentUnavailableException extends RuntimeException
{
    public function render(): RedirectResponse
    {
        return back()->with('toast', ['type' => 'error', 'message' => $this->getMessage()]);
    }
}
