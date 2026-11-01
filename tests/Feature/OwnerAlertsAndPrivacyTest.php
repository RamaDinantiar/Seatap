<?php

namespace Tests\Feature;

use App\Actions\Billing\StartInvoicePayment;
use App\Actions\Privacy\PruneExpiredTokens;
use App\Actions\Privacy\PurgePersonalData;
use App\Enums\ApplicationStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Complaint;
use App\Models\ComplaintPhoto;
use App\Models\Invitation;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenancy;
use App\Models\User;
use App\Notifications\OwnerAlerts;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Pemberitahuan pemilik (PRD 7.13) dan pembersihan data otomatis (TRD 8, PRD OWN-TEN-02 KP6). */
class OwnerAlertsAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
        DB::table('notifications')->delete();
    }

    public function test_new_complaint_notifies_owner_in_app_and_via_whatsapp_and_bell_shows_it(): void
    {
        $this->actingAs(User::where('email', 'dimas@seatap.test')->firstOrFail())
            ->post('/akun/keluhan', ['category' => 'air', 'title' => 'Keran bocor', 'description' => 'Menetes terus.'])->assertSessionHasNoErrors();
        $complaint = Complaint::where('title', 'Keran bocor')->firstOrFail();

        $this->assertSame(1, NotificationLog::where('user_id', $this->sri->id)->where('template', 'keluhan_baru')->count());
        $this->assertSame(1, $this->sri->unreadNotifications()->count());

        $this->actingAs($this->sri)->get('/pemilik')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('notifications.unread', 1)
            ->where('notifications.items.0.kind', 'keluhan')
            ->where('notifications.items.0.title', "Keluhan baru · Kamar {$complaint->room->number}"));

        $id = $this->sri->notifications()->value('id');
        $this->get("/pemilik/notifikasi/{$id}")->assertRedirect(route('owner.complaints.index'));
        $this->assertSame(0, $this->sri->unreadNotifications()->count());

        // Pemilik lain tidak bisa membuka notifikasi Sri.
        $this->actingAs(User::where('email', 'budi@seatap.test')->firstOrFail())->get("/pemilik/notifikasi/{$id}")->assertNotFound();
    }

    public function test_new_application_notifies_owner(): void
    {
        // Data demo memakai pengacakan: pilih tipe kamar Sri yang masih punya kamar kosong.
        $type = RoomType::whereHas('rooms', fn ($q) => $q->where('status', RoomStatus::Tersedia))
            ->whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id)->where('status', 'aktif'))->firstOrFail();
        $applicant = User::where('email', 'tia@seatap.test')->firstOrFail();
        RentalApplication::where('applicant_id', $applicant->id)->update(['status' => ApplicationStatus::Dibatalkan]);

        $this->actingAs($applicant)->post('/akun/pengajuan', [
            'room_type_id' => $type->id, 'move_in_date' => '2026-11-20', 'cycle_months' => 1, 'message' => 'Halo',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->sri->notifications()->where('data->kind', 'pengajuan')->count());
        $this->assertSame(1, NotificationLog::where('user_id', $this->sri->id)->where('template', 'pengajuan_baru')->count());
    }

    public function test_owner_is_told_about_online_payments_only(): void
    {
        $invoice = Invoice::where('owner_id', $this->sri->id)->where('status', 'belum_dibayar')->firstOrFail();
        $payment = app(StartInvoicePayment::class)->handle($invoice);
        $this->post(route('pay.simulate.confirm', $payment), ['method' => 'QRIS', 'outcome' => 'berhasil']);

        $this->assertSame(1, $this->sri->notifications()->where('data->kind', 'pembayaran')->count());

        $other = Invoice::where('owner_id', $this->sri->id)->where('status', 'belum_dibayar')->firstOrFail();
        $this->actingAs($this->sri)->post("/pemilik/tagihan/{$other->id}/lunas-manual", ['note' => 'Tunai'])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->sri->notifications()->where('data->kind', 'pembayaran')->count(), 'Lunas manual tidak memicu notifikasi.');
    }

    public function test_unanswered_items_get_one_reminder_after_24_hours(): void
    {
        $application = RentalApplication::where('owner_id', $this->sri->id)->where('status', ApplicationStatus::Diajukan)->firstOrFail();
        $application->update(['created_at' => now()->subHours(25), 'response_deadline_at' => now()->addHours(47)]);
        RentalApplication::where('owner_id', $this->sri->id)->whereKeyNot($application->id)->update(['created_at' => now()]);
        Complaint::query()->update(['created_at' => now()]);

        $alerts = app(OwnerAlerts::class);
        $this->assertSame(1, $alerts->remindUnanswered());
        $this->assertSame(0, $alerts->remindUnanswered(), 'Pengingat hanya sekali.');
        $this->assertStringContainsString('47 jam', (string) $this->sri->notifications()->first()?->data['body']);
    }

    public function test_owner_loses_access_to_contacts_12_months_after_a_lease_ends(): void
    {
        $tenancy = Tenancy::with('tenant')->where('owner_id', $this->sri->id)->where('status', TenancyStatus::Aktif)
            ->whereHas('tenant', fn ($q) => $q->where('email', '!=', 'dimas@seatap.test'))->firstOrFail();
        $tenancy->update(['status' => TenancyStatus::Berakhir, 'end_date' => '2025-10-01']);
        Tenancy::where('tenant_id', $tenancy->tenant_id)->whereKeyNot($tenancy->id)->delete();

        $this->actingAs($this->sri)->get("/pemilik/penghuni/{$tenancy->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('personalDataHidden', true)->where('profile', null)
            ->where('tenancy.tenant.phone', null)->where('tenancy.tenant.name', $tenancy->tenant->name));

        $tenancy->update(['end_date' => '2026-01-01']);
        $this->get("/pemilik/penghuni/{$tenancy->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('personalDataHidden', false)->where('tenancy.tenant.phone', $tenancy->tenant->phone));
    }

    public function test_weekly_purge_anonymizes_never_activated_tenants_and_old_photos(): void
    {
        Storage::fake('local');
        $room = Room::whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))->where('status', RoomStatus::Tersedia)->firstOrFail();
        $invited = User::create(['account_type' => 'penyewa', 'status' => 'diundang', 'name' => 'Lama Tak Aktif', 'phone' => '+6281200000077', 'email' => 'lama@contoh.test']);
        $invited->tenantProfile()->create(['emergency_contact_name' => 'Ibu', 'emergency_contact_phone' => '0812']);
        $old = Tenancy::create([
            'owner_id' => $this->sri->id, 'property_id' => $room->property_id, 'room_id' => $room->id, 'tenant_id' => $invited->id, 'source' => 'manual',
            'start_date' => '2024-01-01', 'end_date' => '2025-09-30', 'status' => TenancyStatus::Berakhir, 'rent_amount' => 1, 'billing_cycle_months' => 1,
            'cycle_amount' => 1, 'billing_day' => 1, 'next_period_start' => '2024-01-01',
        ]);
        Invitation::create(['invited_by' => $this->sri->id, 'user_id' => $invited->id, 'tenancy_id' => $old->id, 'token_hash' => str_repeat('a', 64), 'expires_at' => '2024-01-08', 'last_sent_at' => '2024-01-01']);

        $recent = User::create(['account_type' => 'penyewa', 'status' => 'diundang', 'name' => 'Baru Pindah', 'phone' => '+6281200000078']);
        Tenancy::create([...$old->only(['owner_id', 'property_id', 'room_id', 'source', 'rent_amount', 'billing_cycle_months', 'cycle_amount', 'billing_day']),
            'tenant_id' => $recent->id, 'start_date' => '2025-01-01', 'end_date' => '2026-06-30', 'status' => TenancyStatus::Berakhir, 'next_period_start' => '2025-01-01']);

        $dimas = User::where('email', 'dimas@seatap.test')->firstOrFail();
        $complaint = Complaint::where('tenant_id', $dimas->id)->firstOrFail();
        $complaint->update(['status' => 'selesai', 'resolved_at' => '2025-08-01']);
        Storage::disk('local')->put('complaints/x/old.jpg', 'x');
        ComplaintPhoto::create(['complaint_id' => $complaint->id, 'path' => 'complaints/x/old.jpg']);
        NotificationLog::create(['user_id' => $dimas->id, 'channel' => 'whatsapp', 'template' => 't', 'destination' => '+62812', 'params' => ['a'], 'status' => 'terkirim', 'created_at' => '2025-06-01']);

        $result = app(PurgePersonalData::class)->handle();

        $this->assertSame(['akun_dianonimkan' => 1, 'foto_keluhan' => 1, 'log_whatsapp' => 1], $result);
        $invited->refresh();
        $this->assertSame('Lama Tak Aktif', $invited->name);
        $this->assertNull($invited->phone);
        $this->assertNull($invited->email);
        $this->assertSame('dianonimkan', $invited->status);
        $this->assertNull($invited->tenantProfile->emergency_contact_name);
        $this->assertSame(0, $invited->invitations()->count());
        $this->assertTrue(Tenancy::whereKey($old->id)->exists(), 'Riwayat sewa tetap ada.');
        Storage::disk('local')->assertMissing('complaints/x/old.jpg');
        $this->assertSame('+6281200000078', $recent->fresh()->phone, 'Belum 12 bulan: tidak disentuh.');
        $this->assertSame('dimas@seatap.test', $dimas->fresh()->email, 'Akun aktif milik penghuni tidak dianonimkan.');

        $this->assertSame(['akun_dianonimkan' => 0, 'foto_keluhan' => 0, 'log_whatsapp' => 0], app(PurgePersonalData::class)->handle(), 'Aman dijalankan ulang.');
    }

    public function test_daily_prune_removes_expired_tokens_but_keeps_fresh_ones(): void
    {
        $tenancy = Tenancy::where('owner_id', $this->sri->id)->firstOrFail();
        $base = ['invited_by' => $this->sri->id, 'user_id' => $tenancy->tenant_id, 'tenancy_id' => $tenancy->id, 'last_sent_at' => now()];
        Invitation::create([...$base, 'token_hash' => str_repeat('b', 64), 'expires_at' => now()->subDays(31)]);
        Invitation::create([...$base, 'token_hash' => str_repeat('c', 64), 'expires_at' => now()->subDays(5)]);
        Invitation::create([...$base, 'token_hash' => str_repeat('d', 64), 'expires_at' => now()->subDays(60), 'accepted_at' => now()->subDays(65)]);
        DB::table('password_reset_tokens')->insert([['email' => 'a@x.test', 'token' => 'x', 'created_at' => now()->subHours(2)], ['email' => 'b@x.test', 'token' => 'y', 'created_at' => now()]]);

        $before = Invitation::count();
        $result = app(PruneExpiredTokens::class)->handle();

        $this->assertSame(1, $result['undangan']);
        $this->assertSame($before - 1, Invitation::count());
        $this->assertSame(1, $result['token_reset_sandi']);
        $this->assertSame(['b@x.test'], DB::table('password_reset_tokens')->pluck('email')->all());
    }
}
