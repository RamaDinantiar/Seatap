<?php

namespace App\Actions\Tenancy;

use App\Actions\Billing\GenerateTenancyInvoices;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Invitation;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenancy;
use App\Support\BillingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pindah kamar (PRD OWN-TEN-02 KP4, App Flow 5.3): penghunian lama berakhir pada tanggal pindah dan penghunian baru
 * di kamar tujuan dimulai pada tanggal yang sama, tersambung lewat `previous_tenancy_id`.
 *
 * Tagihan: periode lama yang dimulai sebelum tanggal pindah tetap milik penghunian lama. Tagihan belum lunas
 * yang dimulai pada/sesudah tanggal pindah dibatalkan; penghunian baru menagih ulang dengan tarif barunya.
 * Periode yang sudah dibayar di muka tidak ditagih ulang.
 */
class MoveTenancyRoom
{
    public function __construct(private GenerateTenancyInvoices $generateInvoices) {}

    public function handle(Tenancy $old, Room $target, CarbonImmutable $date, int $rentAmount): Tenancy
    {
        $new = DB::transaction(function () use ($old, $target, $date, $rentAmount) {
            $old = Tenancy::query()->with('room')->lockForUpdate()->findOrFail($old->id);
            $target = Room::query()->with('property')->lockForUpdate()->findOrFail($target->id);

            if ($old->status === TenancyStatus::Berakhir) {
                throw ValidationException::withMessages(['room_id' => 'Penghunian ini sudah berakhir.']);
            }

            if ($target->property->owner_id !== $old->owner_id) {
                abort(404);
            }

            if ($target->id === $old->room_id || $target->status !== RoomStatus::Tersedia) {
                throw ValidationException::withMessages(['room_id' => 'Pilih kamar tujuan yang berstatus Tersedia.']);
            }

            if ($date->lte($old->start_date) || ($old->end_date && $date->gt($old->end_date))) {
                throw ValidationException::withMessages(['move_date' => 'Tanggal pindah harus setelah tanggal mulai sewa dan sebelum sewa berakhir.']);
            }

            $movesNow = $date->lte(today());

            Invoice::where('tenancy_id', $old->id)->unpaid()->whereDate('period_start', '>=', $date)->update([
                'status' => InvoiceStatus::Dibatalkan, 'cancelled_at' => now(), 'cancel_reason' => 'Pindah kamar',
            ]);

            // Periode berikutnya untuk kamar baru: mengikuti kalender lama, melewati periode yang sudah lunas.
            $next = BillingCalendar::firstStartOnOrAfter($old->start_date, $old->billing_day, $old->billing_cycle_months, $date);
            $paid = Invoice::where('tenancy_id', $old->id)->where('status', InvoiceStatus::Lunas)->whereNotNull('period_start')
                ->pluck('period_start')->map(fn ($d) => CarbonImmutable::parse($d)->toDateString());

            while ($paid->contains($next->toDateString())) {
                $next = BillingCalendar::nextStart($next, $old->billing_day, $old->billing_cycle_months);
            }

            $new = Tenancy::create([
                'owner_id' => $old->owner_id,
                'property_id' => $target->property_id,
                'room_id' => $target->id,
                'tenant_id' => $old->tenant_id,
                'source' => 'pindah_kamar',
                'previous_tenancy_id' => $old->id,
                'start_date' => $date,
                'end_date' => $old->end_date,
                'status' => $movesNow ? TenancyStatus::Aktif : TenancyStatus::AkanDatang,
                'rent_amount' => $rentAmount,
                'billing_cycle_months' => $old->billing_cycle_months,
                'cycle_amount' => $rentAmount * $old->billing_cycle_months,
                'billing_day' => $old->billing_day,
                'next_period_start' => $next,
                'deposit_amount' => $old->deposit_amount,
                'deposit_status' => $old->deposit_status,
            ]);

            $old->update([
                'end_date' => $date,
                'end_reason' => 'pindah_kamar',
                'end_note' => "Pindah ke Kamar {$target->number}",
                'deposit_note' => trim(($old->deposit_note ? $old->deposit_note."\n" : '')."Deposit dialihkan ke penghunian Kamar {$target->number}."),
                'status' => $movesNow ? TenancyStatus::Berakhir : $old->status,
                'ended_at' => $movesNow ? now() : null,
            ]);

            // Undangan yang belum diterima ikut berpindah agar link tetap membuka kamar yang benar.
            Invitation::where('tenancy_id', $old->id)->whereNull('accepted_at')->update(['tenancy_id' => $new->id]);

            if ($movesNow) {
                $old->room->update(['status' => RoomStatus::Tersedia]);
                $target->update(['status' => RoomStatus::Terisi]);
            } else {
                $target->update(['status' => RoomStatus::Dipesan]);
            }

            return $new;
        });

        $this->generateInvoices->forTenancy($new->id, today()->addDays(7));

        return $new;
    }
}
