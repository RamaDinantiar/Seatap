<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceType;
use App\Enums\TenancyStatus;
use App\Models\Invoice;
use App\Models\Tenancy;
use App\Notifications\WhatsAppOutbox;
use App\Support\BillingCalendar;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Terbitkan tagihan sewa untuk periode yang dimulai paling lambat `$horizon` (default: 7 hari lagi, TRD 8).
 *
 * Aman dijalankan ulang: penghunian dikunci, tagihan yang sudah ada untuk (penghunian, awal periode) dilewati,
 * dan constraint unik di database menjadi pengaman terakhir bila dua proses berjalan bersamaan.
 */
class GenerateTenancyInvoices
{
    public function __construct(private CreateInvoice $createInvoice, private WhatsAppOutbox $outbox) {}

    /** @return int jumlah tagihan baru */
    public function forAll(?CarbonInterface $horizon = null): int
    {
        $horizon = CarbonImmutable::parse($horizon ?? today()->addDays(7));
        $created = 0;

        Tenancy::query()
            ->whereIn('status', [TenancyStatus::Aktif, TenancyStatus::AkanDatang])
            ->whereDate('next_period_start', '<=', $horizon)
            ->pluck('id')
            ->each(function (string $id) use ($horizon, &$created) {
                $created += $this->forTenancy($id, $horizon);
            });

        return $created;
    }

    public function forTenancy(string $tenancyId, CarbonInterface $horizon): int
    {
        return DB::transaction(function () use ($tenancyId, $horizon) {
            $tenancy = Tenancy::query()->with(['room.property', 'tenant'])->lockForUpdate()->findOrFail($tenancyId);
            $period = CarbonImmutable::parse($tenancy->next_period_start);
            $created = 0;

            while ($period->lte($horizon) && (! $tenancy->end_date || $period->lte($tenancy->end_date))) {
                $periodEnd = BillingCalendar::periodEnd($period, $tenancy->billing_day, $tenancy->billing_cycle_months);

                if (! Invoice::where('tenancy_id', $tenancy->id)->whereDate('period_start', $period)->exists()) {
                    $created += $this->issue($tenancy, $period, $periodEnd);
                }

                $period = BillingCalendar::nextStart($period, $tenancy->billing_day, $tenancy->billing_cycle_months);
            }

            $tenancy->update(['next_period_start' => $period]);

            return $created;
        });
    }

    private function issue(Tenancy $tenancy, CarbonImmutable $start, CarbonImmutable $end): int
    {
        // Savepoint: dipanggil di dalam transaksi forTenancy(); bentrok constraint unik (proses lain sudah
        // menerbitkan periode ini) tidak boleh membatalkan transaksi luar di PostgreSQL.
        try {
            return DB::transaction(function () use ($tenancy, $start, $end) {
                $invoice = DB::transaction(fn () => $this->createInvoice->handle(InvoiceType::Sewa, $tenancy->tenant, $tenancy->room, [[
                    'kind' => 'sewa',
                    'description' => sprintf('Sewa Kamar %s, %s – %s', $tenancy->room->number, $start->translatedFormat('j M Y'), $end->translatedFormat('j M Y')),
                    'unit_amount' => $tenancy->cycleAmountFor($start),
                ]], $start->addDays($tenancy->room->property->grace_days), [
                    'tenancy_id' => $tenancy->id,
                    'period_start' => $start,
                    'period_end' => $end,
                ]));

                $this->outbox->queue($tenancy->tenant, 'tagihan_terbit', [
                    $invoice->number, $tenancy->room->number, 'Rp'.number_format($invoice->total_amount, 0, ',', '.'),
                    $invoice->due_date->translatedFormat('j M Y'), route('pay.show', $invoice->pay_token),
                ], $invoice);

                return 1;
            });
        } catch (UniqueConstraintViolationException) {
            // Proses lain sudah menerbitkan tagihan periode ini.
            return 0;
        }
    }
}
