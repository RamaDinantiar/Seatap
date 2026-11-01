<?php

namespace App\Actions\Rental;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

/**
 * Tagihan pertama yang lewat batas bayar ditutup: pengajuan kedaluwarsa, kamar kembali Tersedia
 * dan `available_count` tipe kamar bertambah lewat hook Room (TRD 8 · ExpireUnpaidFirstInvoices).
 */
class ExpireUnpaidFirstInvoices
{
    /** @return int jumlah tagihan yang ditutup */
    public function handle(): int
    {
        $ids = Invoice::query()
            ->where('type', InvoiceType::Pertama)
            ->whereIn('status', [InvoiceStatus::BelumDibayar, InvoiceStatus::Pending, InvoiceStatus::Gagal])
            ->where('payable_until', '<', now())
            ->pluck('id');

        return $ids->sum(fn (string $id) => DB::transaction(function () use ($id) {
            $invoice = Invoice::query()->with(['room'])->lockForUpdate()->findOrFail($id);

            // Diperiksa ulang di dalam kunci: pembayaran bisa saja masuk sesaat sebelumnya.
            if (! in_array($invoice->status, [InvoiceStatus::BelumDibayar, InvoiceStatus::Pending, InvoiceStatus::Gagal], true)) {
                return 0;
            }

            $invoice->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Kedaluwarsa]);
            $invoice->update(['status' => InvoiceStatus::Kedaluwarsa]);
            $invoice->application()->where('status', ApplicationStatus::Disetujui)->update(['status' => ApplicationStatus::Kedaluwarsa]);

            if ($invoice->room->status === RoomStatus::Dipesan) {
                $invoice->room->update(['status' => RoomStatus::Tersedia]);
            }

            return 1;
        }));
    }
}
