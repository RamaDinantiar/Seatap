<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\OwnerProfile;
use App\Models\Payment;
use App\Payments\Xendit\XenditClient;
use App\Payments\Xendit\XenditException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Gateway Xendit Invoice API (TRD 7.3–7.4). Dipakai otomatis saat XENDIT_SECRET_KEY terisi.
 *
 * XENDIT_PLATFORM=true: invoice dibuat atas nama sub-akun pemilik (for-user-id) sehingga dana masuk ke saldo pemilik.
 * XENDIT_PLATFORM=false: invoice dibuat di akun Seatap sendiri — hanya untuk mencoba Test Mode sebelum xenPlatform aktif.
 */
class XenditGateway implements PaymentGateway
{
    /** Tagihan rutin: satu percobaan bayar berlaku 24 jam (TRD 7.4). */
    private const DEFAULT_DURATION = 86_400;

    public function __construct(private XenditClient $client) {}

    public function createCheckout(Invoice $invoice, Payment $payment): Payment
    {
        $invoice->loadMissing(['tenant', 'property', 'room', 'items']);
        $forUserId = $this->subAccountFor($invoice);

        $headers = array_filter([
            'for-user-id' => $forUserId,
            'with-split-rule' => $forUserId ? config('services.xendit.split_rule_id') : null,
        ]);

        try {
            $remote = $this->client->createInvoice($this->invoiceBody($invoice, $payment), $headers);
        } catch (XenditException $e) {
            Log::error('Gagal membuat invoice Xendit', ['payment_id' => $payment->id, 'status' => $e->getCode(), 'error_code' => $e->errorCode, 'message' => $e->getMessage()]);

            throw new PaymentUnavailableException('Pembayaran online sedang gangguan. Coba lagi beberapa saat lagi.', previous: $e);
        }

        $payment->update([
            'provider' => 'xendit',
            'provider_invoice_id' => (string) $remote['id'],
            'provider_account_id' => $forUserId,
            'checkout_url' => (string) $remote['invoice_url'],
            'expires_at' => isset($remote['expiry_date']) ? Carbon::parse((string) $remote['expiry_date']) : now()->addSeconds(self::DEFAULT_DURATION),
        ]);

        return $payment;
    }

    public function retrieve(Payment $payment): ?array
    {
        if ($payment->provider !== 'xendit' || ! $payment->provider_invoice_id) {
            return null;
        }

        $remote = $this->client->getInvoice($payment->provider_invoice_id, $payment->provider_account_id);

        return [
            'status' => (string) ($remote['status'] ?? ''),
            'amount' => (int) ($remote['paid_amount'] ?? $remote['amount'] ?? 0),
            'method' => self::methodCode($remote['payment_method'] ?? null, $remote['payment_channel'] ?? null),
        ];
    }

    /**
     * Ubah metode Xendit ke kode Seatap (lihat PAYMENT_METHOD_LABEL di frontend).
     * Contoh: BANK_TRANSFER + BCA → VA_BCA, QR_CODE → QRIS, EWALLET + OVO → OVO.
     */
    public static function methodCode(?string $method, ?string $channel): ?string
    {
        $method = strtoupper((string) $method);
        $channel = strtoupper((string) $channel);

        return match (true) {
            $method === 'QR_CODE' || $channel === 'QRIS' => 'QRIS',
            $method === 'BANK_TRANSFER' && $channel !== '' => 'VA_'.$channel,
            $channel !== '' => $channel,
            $method !== '' => $method,
            default => null,
        };
    }

    /** Sub-akun tujuan dana, atau null bila xenPlatform belum dipakai. */
    private function subAccountFor(Invoice $invoice): ?string
    {
        if (! config('services.xendit.platform')) {
            return null;
        }

        $profile = OwnerProfile::find($invoice->owner_id);

        if (! $profile?->xendit_sub_account_id || $profile->kyc_status !== 'aktif') {
            throw new PaymentUnavailableException('Pemilik kos belum mengaktifkan pembayaran online. Silakan bayar langsung ke pemilik.');
        }

        return $profile->xendit_sub_account_id;
    }

    /** @return array<string, mixed> */
    private function invoiceBody(Invoice $invoice, Payment $payment): array
    {
        $tenant = $invoice->tenant;
        $doneUrl = route('pay.done', $invoice->pay_token);

        // Tagihan pertama pengajuan: berlaku sampai batas bayar; tagihan rutin: 24 jam per percobaan.
        $duration = $invoice->payable_until
            ? max(300, (int) now()->diffInSeconds($invoice->payable_until, false))
            : self::DEFAULT_DURATION;

        $items = $invoice->items->sortBy('sort_order');

        return array_filter([
            'external_id' => $payment->id,
            'amount' => $payment->amount,
            'currency' => 'IDR',
            'description' => sprintf('%s · Kamar %s · %s', $invoice->property->name, $invoice->room->number, $invoice->periodLabel()),
            'invoice_duration' => $duration,
            'success_redirect_url' => $doneUrl,
            'failure_redirect_url' => $doneUrl,
            'should_send_email' => false,
            'customer' => array_filter([
                'given_names' => $tenant?->name,
                'mobile_number' => $tenant?->phone,
                'email' => $tenant?->email,
            ]),
            // Xendit menolak harga negatif; rincian diskon cukup tampil di halaman tagihan Seatap.
            'items' => $items->every(fn (InvoiceItem $i) => $i->unit_amount > 0) ? $items->map(fn (InvoiceItem $i) => [
                'name' => $i->description,
                'quantity' => $i->quantity,
                'price' => $i->unit_amount,
            ])->values()->all() : null,
        ], fn ($v) => $v !== null && $v !== []);
    }
}
