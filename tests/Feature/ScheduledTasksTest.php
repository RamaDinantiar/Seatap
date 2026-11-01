<?php

namespace Tests\Feature;

use App\Actions\Billing\GenerateTenancyInvoices;
use App\Actions\Notifications\NotifyEndingTenancies;
use App\Actions\Notifications\SendInvoiceReminders;
use App\Actions\Rental\ExpireStaleApplications;
use App\Actions\Reports\SnapshotOccupancy;
use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Tugas terjadwal TRD 8: pengingat, kedaluwarsa pengajuan, sewa berakhir, snapshot okupansi. */
class ScheduledTasksTest extends TestCase
{
    use RefreshDatabase;

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
    }

    /** Penghunian bersih di kamar kosong Sri, dengan satu tagihan sewa yang jatuh tempo `$due`. */
    private function invoiceDue(string $due): Invoice
    {
        $room = Room::with('property')->whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))->where('status', RoomStatus::Tersedia)->firstOrFail();
        $room->property->update(['grace_days' => 0]);
        $tenancy = Tenancy::create([
            'owner_id' => $this->sri->id, 'property_id' => $room->property_id, 'room_id' => $room->id,
            'tenant_id' => User::where('email', 'rina@seatap.test')->value('id'), 'source' => 'manual',
            'start_date' => $due, 'status' => TenancyStatus::Aktif, 'rent_amount' => 1_000_000,
            'billing_cycle_months' => 1, 'cycle_amount' => 1_000_000, 'billing_day' => CarbonImmutable::parse($due)->day,
            'next_period_start' => $due,
        ]);
        $room->update(['status' => RoomStatus::Terisi]);
        app(GenerateTenancyInvoices::class)->forTenancy($tenancy->id, CarbonImmutable::parse($due));

        return Invoice::where('tenancy_id', $tenancy->id)->firstOrFail();
    }

    /** @return list<string> */
    private function reminderLabels(Invoice $invoice): array
    {
        return NotificationLog::where('related_id', $invoice->id)->whereNotNull('dedupe_key')->orderBy('created_at')
            ->pluck('dedupe_key')->map(fn ($k) => explode(':', $k)[2])->all();
    }

    public function test_reminders_follow_h_minus_3_to_h_plus_3_and_run_once_per_day(): void
    {
        $invoice = $this->invoiceDue('2026-11-15');
        $this->assertSame(1, NotificationLog::where('related_id', $invoice->id)->where('template', 'tagihan_terbit')->count());

        foreach (range(10, 19) as $day) {
            $this->travelTo("2026-11-{$day} 09:00:00");
            app(SendInvoiceReminders::class)->handle();
            app(SendInvoiceReminders::class)->handle();
        }

        $this->assertSame(['H-3', 'H-1', 'H0', 'H+1', 'H+3'], $this->reminderLabels($invoice));
        $this->assertSame(['tagihan_terlambat', 'tagihan_terlambat'], NotificationLog::where('related_id', $invoice->id)
            ->where('dedupe_key', 'like', '%H+%')->orderBy('created_at')->pluck('template')->all());

        $log = NotificationLog::where('dedupe_key', "invoice:{$invoice->id}:H-3")->firstOrFail();
        $this->assertSame('antre', $log->status);
        $this->assertSame([$invoice->number, 'Rp1.000.000', '15 Nov 2026', route('pay.show', $invoice->pay_token)], $log->params);
    }

    public function test_no_reminders_for_paid_invoices_first_invoices_or_disabled_properties(): void
    {
        $paid = $this->invoiceDue('2026-11-13');
        $paid->update(['status' => InvoiceStatus::Lunas]);

        $disabled = $this->invoiceDue('2026-11-13');
        Property::whereKey($disabled->property_id)->update(['reminders_enabled' => false]);

        $first = $this->invoiceDue('2026-11-13');
        $first->update(['type' => InvoiceType::Pertama]);

        app(SendInvoiceReminders::class)->handle();

        foreach ([$paid, $disabled, $first] as $invoice) {
            $this->assertSame([], $this->reminderLabels($invoice));
        }
    }

    public function test_owner_toggles_reminders_per_property(): void
    {
        $property = Property::where('owner_id', $this->sri->id)->firstOrFail();

        $this->actingAs($this->sri)->patch("/pemilik/properti/{$property->id}/pengingat", ['enabled' => false])->assertSessionHasNoErrors();
        $this->assertFalse($property->fresh()->reminders_enabled);

        $other = User::where('account_type', 'pemilik')->whereKeyNot($this->sri->id)->firstOrFail();
        $this->actingAs($other)->patch("/pemilik/properti/{$property->id}/pengingat", ['enabled' => true])->assertNotFound();
    }

    public function test_resending_a_link_queues_a_whatsapp_message(): void
    {
        $invoice = $this->invoiceDue('2026-11-15');

        $this->actingAs($this->sri)->post("/pemilik/tagihan/{$invoice->id}/kirim-ulang")->assertSessionHas('toast');

        $this->assertSame(1, NotificationLog::where('related_id', $invoice->id)->where('template', 'pengingat_tagihan')->count());
    }

    public function test_unanswered_applications_expire_after_72_hours(): void
    {
        $stale = RentalApplication::where('status', ApplicationStatus::Diajukan)->firstOrFail();
        $stale->update(['response_deadline_at' => now()->subMinute()]);
        $fresh = RentalApplication::where('status', ApplicationStatus::Diajukan)->whereKeyNot($stale->id)->first();
        $fresh?->update(['response_deadline_at' => now()->addHour()]);

        $this->assertGreaterThanOrEqual(1, app(ExpireStaleApplications::class)->handle());

        $this->assertSame(ApplicationStatus::Kedaluwarsa, $stale->fresh()->status);
        if ($fresh) {
            $this->assertSame(ApplicationStatus::Diajukan, $fresh->fresh()->status);
        }
        $this->assertSame(0, app(ExpireStaleApplications::class)->handle(), 'Aman dijalankan ulang.');
    }

    public function test_tenants_and_owners_are_told_30_and_7_days_before_a_lease_ends(): void
    {
        $tenancy = $this->invoiceDue('2026-11-15')->tenancy;
        $tenancy->update(['end_date' => '2026-12-10']);

        app(NotifyEndingTenancies::class)->handle();
        $this->travelTo('2026-12-03 08:00:00');
        app(NotifyEndingTenancies::class)->handle();
        app(NotifyEndingTenancies::class)->handle();

        $keys = NotificationLog::where('related_id', $tenancy->id)->orderBy('created_at')->pluck('dedupe_key')->all();
        $this->assertSame([
            "tenancy:{$tenancy->id}:end-30", "tenancy:{$tenancy->id}:end-30-owner",
            "tenancy:{$tenancy->id}:end-7", "tenancy:{$tenancy->id}:end-7-owner",
        ], $keys, 'Penghuni dan pemilik masing-masing diberi tahu sekali per tenggat.');
    }

    public function test_room_move_does_not_trigger_a_lease_ending_notice(): void
    {
        $tenancy = $this->invoiceDue('2026-11-15')->tenancy;
        $tenancy->update(['end_date' => '2026-12-10', 'end_reason' => 'pindah_kamar']);

        $this->assertSame(0, app(NotifyEndingTenancies::class)->handle());
    }

    public function test_occupancy_snapshot_matches_room_counts_and_overwrites_same_day(): void
    {
        $property = Property::where('owner_id', $this->sri->id)->firstOrFail();

        app(SnapshotOccupancy::class)->handle();
        Room::where('property_id', $property->id)->where('status', RoomStatus::Tersedia)->firstOrFail()->update(['status' => RoomStatus::Maintenance]);
        app(SnapshotOccupancy::class)->handle();

        $row = DB::table('occupancy_snapshots')->where('property_id', $property->id)->where('snapshot_date', '2026-11-10')->first();
        $rooms = Room::where('property_id', $property->id)->get();

        $this->assertSame(1, DB::table('occupancy_snapshots')->where('property_id', $property->id)->where('snapshot_date', '2026-11-10')->count());
        $this->assertSame($rooms->count(), (int) $row->total_rooms);
        $this->assertSame($rooms->where('status', RoomStatus::Terisi)->count(), (int) $row->occupied_rooms);
        $this->assertSame($rooms->where('status', RoomStatus::Maintenance)->count(), (int) $row->maintenance_rooms);
    }
}
