<?php

namespace App\Actions\Notifications;

use App\Enums\InvoiceType;
use App\Models\Invoice;
use App\Notifications\WhatsAppOutbox;
use Carbon\CarbonImmutable;

/**
 * Pengingat tagihan H-3, H-1, H0, H+1, H+3 terhadap jatuh tempo, pukul 09.00 WIB (PRD OWN-INV-04, TRD 8).
 *
 * Hanya tagihan sewa dan tambahan yang masih bisa dibayar, di properti yang pengingatnya aktif.
 * Tagihan pertama tidak diingatkan: batas bayarnya hitungan jam, bukan hari.
 * Aman dijalankan ulang: setiap (tagihan, hari) hanya sekali lewat `dedupe_key`.
 */
class SendInvoiceReminders
{
    /** Selisih hari ke jatuh tempo → label pengingat. Negatif = sudah lewat. */
    public const SCHEDULE = [3 => 'H-3', 1 => 'H-1', 0 => 'H0', -1 => 'H+1', -3 => 'H+3'];

    public function __construct(private WhatsAppOutbox $outbox) {}

    /** @return int jumlah pengingat baru yang diantrekan */
    public function handle(): int
    {
        $today = CarbonImmutable::today();
        $queued = 0;

        Invoice::query()
            ->with(['tenant', 'room'])
            ->unpaid()
            ->whereIn('type', [InvoiceType::Sewa, InvoiceType::Tambahan])
            ->whereDate('due_date', '>=', $today->subDays(3))
            ->whereDate('due_date', '<=', $today->addDays(3))
            ->whereHas('property', fn ($q) => $q->where('reminders_enabled', true))
            ->each(function (Invoice $invoice) use ($today, &$queued) {
                $days = (int) $today->diffInDays($invoice->due_date, false);
                $label = self::SCHEDULE[$days] ?? null;

                if (! $label) {
                    return;
                }

                $amount = 'Rp'.number_format($invoice->total_amount, 0, ',', '.');
                $due = $invoice->due_date->translatedFormat('j M Y');
                $url = route('pay.show', $invoice->pay_token);

                $queued += (int) $this->outbox->queue(
                    $invoice->tenant,
                    $days >= 0 ? 'pengingat_tagihan' : 'tagihan_terlambat',
                    [$invoice->number, $amount, $due, $url],
                    $invoice,
                    "invoice:{$invoice->id}:{$label}",
                );
            });

        return $queued;
    }
}
