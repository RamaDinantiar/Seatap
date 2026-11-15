<?php

namespace Tests\Feature;

use App\Actions\Billing\GenerateTenancyInvoices;
use App\Actions\Tenancy\SyncTenancyStatuses;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Invitation;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Kelola penghuni oleh pemilik: tambah manual + undangan, pindah kamar, ubah tarif, masa sewa (PRD OWN-TEN-01/02, AUTH-04). */
class TenantManagementTest extends TestCase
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
    }

    /** @return list<Room> */
    private function freeRooms(int $count = 2): array
    {
        return Room::whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))
            ->where('status', RoomStatus::Tersedia)->take($count)->get()->all();
    }

    /** @param array<string, mixed> $overrides */
    private function addTenant(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->sri)->post('/pemilik/penghuni', [
            'name' => 'Ayu Lestari',
            'phone' => '0857 1234 5678',
            'email' => '',
            'gender' => 'perempuan',
            'room_id' => $this->freeRooms(1)[0]->id,
            'start_date' => '2026-03-05',
            'end_date' => '',
            'rent_amount' => 1_200_000,
            'billing_cycle_months' => 1,
            'first_period_start' => '2026-11-05',
            'deposit_amount' => 500_000,
            'deposit_status' => 'dibayar',
            'emergency_contact_name' => 'Ibu Ayu',
            'emergency_contact_phone' => '081311112222',
            'emergency_contact_relation' => 'Orang tua',
            ...$overrides,
        ]);
    }

    private function manualTenancy(): Tenancy
    {
        $this->addTenant()->assertRedirect();

        return Tenancy::where('source', 'manual')->whereHas('tenant', fn ($q) => $q->where('phone', '+6285712345678'))->firstOrFail();
    }

    public function test_owner_adds_manual_tenant_without_backdated_invoices_and_an_invitation(): void
    {
        $response = $this->addTenant();
        $tenancy = Tenancy::whereHas('tenant', fn ($q) => $q->where('phone', '+6285712345678'))->firstOrFail();

        $response->assertRedirect("/pemilik/penghuni/{$tenancy->id}")->assertSessionHas('invite_link');
        $this->assertSame('diundang', $tenancy->tenant->status);
        $this->assertNull($tenancy->tenant->password);
        $this->assertSame(TenancyStatus::Aktif, $tenancy->status);
        $this->assertSame(RoomStatus::Terisi, $tenancy->room->fresh()->status);
        $this->assertSame(5, $tenancy->billing_day);
        $this->assertSame('perempuan', $tenancy->tenant->tenantProfile->gender->value);

        // Hanya periode berjalan yang ditagih; Maret–Oktober tidak ditagih mundur. Periode 5 Des belum masuk jendela 7 hari.
        $this->assertSame(['2026-11-05'], $tenancy->invoices()->pluck('period_start')->map->toDateString()->all());
        $this->assertSame(1_200_000, $tenancy->invoices()->first()->total_amount);
        $this->assertSame(1, Invitation::where('tenancy_id', $tenancy->id)->count());
    }

    public function test_first_period_must_come_from_the_offered_options(): void
    {
        $this->addTenant(['first_period_start' => '2026-06-05'])->assertSessionHasErrors('first_period_start');
        $this->addTenant(['first_period_start' => '2026-11-06'])->assertSessionHasErrors('first_period_start');
        $this->assertFalse(User::where('phone', '+6285712345678')->exists());
    }

    public function test_existing_tenant_account_is_linked_instead_of_invited(): void
    {
        $rina = User::where('email', 'rina@seatap.test')->firstOrFail();

        $this->addTenant(['phone' => $rina->phone, 'name' => 'Nama Lain'])->assertSessionMissing('invite_link');

        $tenancy = Tenancy::where('tenant_id', $rina->id)->where('rent_amount', 1_200_000)->whereDate('start_date', '2026-03-05')->firstOrFail();
        $this->assertSame($rina->id, $tenancy->tenant_id);
        $this->assertSame('Rina', explode(' ', $rina->fresh()->name)[0], 'Nama akun yang sudah ada tidak ditimpa.');
        $this->assertSame(0, Invitation::count());
    }

    public function test_owner_phone_cannot_be_used_for_a_tenant(): void
    {
        $this->addTenant(['phone' => $this->sri->phone])->assertSessionHasErrors('phone');
    }

    public function test_room_must_be_available_and_owned(): void
    {
        $occupied = Room::whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))->where('status', RoomStatus::Terisi)->firstOrFail();
        $this->addTenant(['room_id' => $occupied->id])->assertSessionHasErrors('room_id');

        $other = Room::whereHas('property', fn ($q) => $q->where('owner_id', '!=', $this->sri->id))->firstOrFail();
        $this->addTenant(['room_id' => $other->id])->assertNotFound();
    }

    public function test_invited_tenant_activates_account_from_link(): void
    {
        $this->addTenant();
        $link = session('invite_link');
        $path = parse_url($link, PHP_URL_PATH);

        auth()->logout();
        $this->get($path)->assertOk()->assertInertia(fn ($page) => $page->component('auth/invitation')->where('state', 'aktif')->where('invitation.name', 'Ayu Lestari'));

        $this->post($path, ['password' => 'Rahasia#123', 'password_confirmation' => 'Rahasia#123', 'terms' => '1'])->assertRedirect(route('tenant.home'));

        $user = User::where('phone', '+6285712345678')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('aktif', $user->status);
        $this->get($path)->assertInertia(fn ($page) => $page->where('state', 'sudah_aktif'));
    }

    public function test_resending_invitation_invalidates_old_link_and_links_expire(): void
    {
        $tenancy = $this->manualTenancy();
        $old = parse_url(session('invite_link'), PHP_URL_PATH);

        $this->post("/pemilik/penghuni/{$tenancy->id}/undangan")->assertSessionHas('invite_link');
        $new = parse_url(session('invite_link'), PHP_URL_PATH);

        $this->get($old)->assertInertia(fn ($page) => $page->where('state', 'tidak_ditemukan'));
        $this->get($new)->assertInertia(fn ($page) => $page->where('state', 'aktif'));
        $this->assertSame(2, Invitation::firstOrFail()->send_count);

        $this->travel(8)->days();
        $this->get($new)->assertInertia(fn ($page) => $page->where('state', 'kedaluwarsa'));
        $this->post($new, ['password' => 'Rahasia#123', 'password_confirmation' => 'Rahasia#123'])->assertStatus(410);
    }

    public function test_move_room_today_ends_old_tenancy_and_rebills_future_period(): void
    {
        $tenancy = $this->manualTenancy();
        $target = $this->freeRooms(1)[0];

        // Tagihan Desember sudah terbit (7 hari sebelum 5 Des) lalu penghuni pindah 1 Des.
        $this->travelTo('2026-11-30 09:00:00');
        app(GenerateTenancyInvoices::class)->forAll();
        $december = Invoice::where('tenancy_id', $tenancy->id)->whereDate('period_start', '2026-12-05')->firstOrFail();
        $this->travelTo('2026-12-01 09:00:00');

        $this->actingAs($this->sri)->post("/pemilik/penghuni/{$tenancy->id}/pindah-kamar", [
            'room_id' => $target->id, 'move_date' => '2026-12-01', 'rent_amount' => 1_500_000,
        ])->assertRedirect();

        $tenancy->refresh();
        $new = Tenancy::where('previous_tenancy_id', $tenancy->id)->firstOrFail();

        $this->assertSame(TenancyStatus::Berakhir, $tenancy->status);
        $this->assertSame('pindah_kamar', $tenancy->end_reason);
        $this->assertSame(RoomStatus::Tersedia, $tenancy->room->fresh()->status);
        $this->assertSame(TenancyStatus::Aktif, $new->status);
        $this->assertSame('pindah_kamar', $new->source);
        $this->assertSame(RoomStatus::Terisi, $target->fresh()->status);
        $this->assertSame(500_000, $new->deposit_amount);

        $this->assertSame(InvoiceStatus::Dibatalkan, $december->fresh()->status);
        $rebilled = Invoice::where('tenancy_id', $new->id)->whereDate('period_start', '2026-12-05')->firstOrFail();
        $this->assertSame(1_500_000, $rebilled->total_amount);
        $this->assertSame(1, Invitation::where('tenancy_id', $new->id)->count(), 'Undangan ikut berpindah.');
    }

    public function test_move_room_skips_prepaid_period(): void
    {
        $tenancy = $this->manualTenancy();
        $november = Invoice::where('tenancy_id', $tenancy->id)->firstOrFail();
        $november->update(['status' => InvoiceStatus::Lunas, 'paid_at' => now(), 'paid_via' => 'manual', 'manual_payment_note' => 'Tunai']);

        $this->post("/pemilik/penghuni/{$tenancy->id}/pindah-kamar", [
            'room_id' => $this->freeRooms(1)[0]->id, 'move_date' => '2026-11-05', 'rent_amount' => 1_300_000,
        ])->assertRedirect();

        $new = Tenancy::where('previous_tenancy_id', $tenancy->id)->firstOrFail();
        $this->assertSame('2026-12-05', $new->next_period_start->toDateString());
        $this->assertSame(0, $new->invoices()->count());
    }

    public function test_future_move_books_target_and_daily_sync_switches_rooms(): void
    {
        $tenancy = $this->manualTenancy();
        $target = $this->freeRooms(1)[0];

        $this->post("/pemilik/penghuni/{$tenancy->id}/pindah-kamar", [
            'room_id' => $target->id, 'move_date' => '2026-11-20', 'rent_amount' => 1_200_000,
        ])->assertRedirect();

        $new = Tenancy::where('previous_tenancy_id', $tenancy->id)->firstOrFail();
        $this->assertSame(TenancyStatus::AkanDatang, $new->status);
        $this->assertSame(TenancyStatus::Aktif, $tenancy->fresh()->status);
        $this->assertSame(RoomStatus::Dipesan, $target->fresh()->status);

        $this->travelTo('2026-11-20 00:05:00');
        $result = app(SyncTenancyStatuses::class)->handle();
        $this->assertGreaterThanOrEqual(1, $result['ended'], 'Data demo bisa punya penghunian lain yang berakhir sebelum tanggal ini.');
        $this->assertSame(1, $result['started']);
        $this->assertSame(['ended' => 0, 'started' => 0], app(SyncTenancyStatuses::class)->handle(), 'Aman dijalankan ulang.');

        $this->assertSame(TenancyStatus::Berakhir, $tenancy->fresh()->status);
        $this->assertSame(RoomStatus::Tersedia, $tenancy->room->fresh()->status);
        $this->assertSame(TenancyStatus::Aktif, $new->fresh()->status);
        $this->assertSame(RoomStatus::Terisi, $target->fresh()->status);
    }

    public function test_cannot_move_into_unavailable_room_or_before_start(): void
    {
        $tenancy = $this->manualTenancy();
        $occupied = Room::whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))->where('status', RoomStatus::Terisi)->whereKeyNot($tenancy->room_id)->firstOrFail();

        $this->post("/pemilik/penghuni/{$tenancy->id}/pindah-kamar", ['room_id' => $occupied->id, 'move_date' => '2026-11-10', 'rent_amount' => 1])->assertSessionHasErrors('room_id');
        $this->post("/pemilik/penghuni/{$tenancy->id}/pindah-kamar", ['room_id' => $this->freeRooms(1)[0]->id, 'move_date' => '2026-03-05', 'rent_amount' => 1])->assertSessionHasErrors('move_date');
        $this->assertSame(0, Tenancy::where('previous_tenancy_id', $tenancy->id)->count());
    }

    public function test_rate_change_applies_from_chosen_period(): void
    {
        $tenancy = $this->manualTenancy();
        $this->assertSame('2026-12-05', $tenancy->fresh()->next_period_start->toDateString());

        // Periode yang tagihannya sudah terbit tidak bisa dipilih.
        $this->post("/pemilik/penghuni/{$tenancy->id}/tarif", ['rent_amount' => 1_350_000, 'effective_from' => '2026-11-05'])->assertSessionHasErrors('effective_from');
        $this->post("/pemilik/penghuni/{$tenancy->id}/tarif", ['rent_amount' => 1_350_000, 'effective_from' => '2027-01-05'])->assertSessionHasNoErrors();

        app(GenerateTenancyInvoices::class)->forTenancy($tenancy->id, now()->parse('2027-01-05'));
        $amounts = Invoice::where('tenancy_id', $tenancy->id)->orderBy('period_start')->pluck('total_amount')->all();

        $this->assertSame([1_200_000, 1_200_000, 1_350_000], $amounts);
    }

    public function test_extend_or_shorten_term(): void
    {
        $tenancy = $this->manualTenancy();
        $this->travelTo('2026-11-30 09:00:00');
        app(GenerateTenancyInvoices::class)->forAll();
        $this->travelTo('2026-11-10 09:00:00');

        $this->patch("/pemilik/penghuni/{$tenancy->id}/masa-sewa", ['end_date' => '2026-12-01'])->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Dibatalkan, Invoice::where('tenancy_id', $tenancy->id)->whereDate('period_start', '2026-12-05')->firstOrFail()->status);

        $this->patch("/pemilik/penghuni/{$tenancy->id}/masa-sewa", ['end_date' => null])->assertSessionHasNoErrors();
        $this->assertNull($tenancy->fresh()->end_date);

        $this->patch("/pemilik/penghuni/{$tenancy->id}/masa-sewa", ['end_date' => '2026-11-01'])->assertSessionHasErrors('end_date');
    }

    public function test_other_owner_cannot_manage_tenancy(): void
    {
        $tenancy = $this->manualTenancy();
        $other = User::where('account_type', 'pemilik')->whereKeyNot($this->sri->id)->firstOrFail();

        $this->actingAs($other)->post("/pemilik/penghuni/{$tenancy->id}/tarif", ['rent_amount' => 1, 'effective_from' => '2026-12-05'])->assertNotFound();
        $this->actingAs($other)->post("/pemilik/penghuni/{$tenancy->id}/undangan")->assertNotFound();
    }

    public function test_pages_render(): void
    {
        $tenancy = $this->manualTenancy();

        $this->get('/pemilik/penghuni/tambah')->assertOk()->assertInertia(fn ($page) => $page->component('owner/tenants/create')->has('rooms'));
        $this->get("/pemilik/penghuni/{$tenancy->id}")->assertOk()->assertInertia(fn ($page) => $page
            ->component('owner/tenants/show')
            ->where('invitation.status', 'menunggu')
            ->has('rateOptions', 6)
            ->where('tenancy.source', 'manual'));
    }
}
