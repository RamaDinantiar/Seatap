<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Tenancy;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Skenario kritis dari Implementation Plan bagian 6.1. */
class SeatapFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/cari?lokasi=UI')->assertOk();
        $this->get('/kos/'.Property::first()->slug)->assertOk();
        $this->get('/masuk')->assertOk();
        $this->get('/daftar')->assertOk();
    }

    public function test_seeker_searches_inside_account_area(): void
    {
        // Pencari yang login mencari dari /akun/cari (layout akun), halaman publik /cari tetap tersedia.
        $this->actingAs($this->user('rina@seatap.test'))
            ->get('/akun/cari?lokasi=UI')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('tenant/search')->has('items'));

        $this->get('/cari')->assertInertia(fn ($page) => $page->component('public/search'));
        $this->post('/logout');
        $this->get('/akun/cari')->assertRedirect('/masuk');
    }

    public function test_login_with_email_or_phone_redirects_by_role(): void
    {
        $this->post('/login', ['login' => 'sri@seatap.test', 'password' => 'password1'])->assertRedirect('/pemilik');
        $this->post('/logout');

        $this->post('/login', ['login' => '0812-1111-6789', 'password' => 'password1'])->assertRedirect('/akun');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/login', ['login' => 'sri@seatap.test', 'password' => 'salah123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_too_many_login_attempts_show_friendly_message(): void
    {
        foreach (range(1, 5) as $_) {
            $this->post('/login', ['login' => 'sri@seatap.test', 'password' => 'salah123']);
        }

        $this->from('/masuk')->post('/login', ['login' => 'sri@seatap.test', 'password' => 'password1'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.']);
        $this->assertGuest();
    }

    public function test_register_as_owner_creates_owner_profile(): void
    {
        $this->post('/register', [
            'account_type' => 'pemilik',
            'name' => 'Pak Joko',
            'contact' => '081355557777',
            'password' => 'Rahasia#123',
            'password_confirmation' => 'Rahasia#123',
            'terms' => '1',
        ])->assertRedirect('/verifikasi');

        $user = User::where('phone', '+6281355557777')->first();
        $this->assertTrue($user->isOwner());
        $this->assertNotNull($user->ownerProfile);
    }

    public function test_register_does_not_reveal_existing_account(): void
    {
        $this->post('/register', [
            'account_type' => 'penyewa', 'name' => 'Rina', 'contact' => 'rina@seatap.test',
            'password' => 'Rahasia#123', 'password_confirmation' => 'Rahasia#123', 'terms' => '1',
        ])->assertSessionHasErrors(['contact' => 'Data ini tidak dapat dipakai untuk mendaftar. Silakan masuk atau gunakan data lain.']);
    }

    public function test_owner_cannot_access_another_owners_data(): void
    {
        $budi = $this->user('budi@seatap.test');
        $sriTenancy = Tenancy::where('owner_id', $this->user('sri@seatap.test')->id)->first();
        $sriInvoice = Invoice::where('owner_id', $this->user('sri@seatap.test')->id)->unpaid()->first();

        $this->actingAs($budi)->get("/pemilik/penghuni/{$sriTenancy->id}")->assertNotFound();
        $this->actingAs($budi)->post("/pemilik/tagihan/{$sriInvoice->id}/lunas-manual", ['note' => 'x'])->assertNotFound();
    }

    public function test_tenant_cannot_open_owner_area_and_vice_versa(): void
    {
        $this->actingAs($this->user('dimas@seatap.test'))->get('/pemilik')->assertRedirect('/akun');
        $this->actingAs($this->user('sri@seatap.test'))->get('/akun')->assertRedirect('/pemilik');
    }

    public function test_full_rental_flow_apply_approve_pay_becomes_occupant(): void
    {
        $rina = $this->user('rina@seatap.test');
        $sri = $this->user('sri@seatap.test');
        $application = RentalApplication::where('applicant_id', $rina->id)->firstOrFail();
        $room = $application->roomType->rooms()->where('status', RoomStatus::Tersedia)->firstOrFail();

        // Pemilik menyetujui: kamar Dipesan, tagihan pertama terbit.
        $this->actingAs($sri)->post("/pemilik/pengajuan/{$application->id}/setujui", ['room_id' => $room->id, 'hold_hours' => 24])->assertRedirect();
        $application->refresh();
        $this->assertSame(ApplicationStatus::Disetujui, $application->status);
        $this->assertSame(RoomStatus::Dipesan, $room->fresh()->status);
        $invoice = $application->firstInvoice;
        $this->assertSame($application->quoted_rent_amount + $application->quoted_deposit_amount, $invoice->total_amount);

        // Penyewa membayar lewat link bayar (gateway simulasi).
        $this->post('/logout');
        $response = $this->post("/bayar/{$invoice->pay_token}");
        $payment = $invoice->payments()->first();
        $this->assertNotNull($payment);
        $this->assertSame(InvoiceStatus::Pending, $invoice->fresh()->status);

        // Menekan Bayar Sekarang lagi memakai pembayaran pending yang sama.
        $this->post("/bayar/{$invoice->pay_token}");
        $this->assertSame(1, $invoice->payments()->count());

        $this->post("/simulasi-bayar/{$payment->id}", ['method' => 'QRIS', 'outcome' => 'berhasil'])->assertRedirect("/bayar/{$invoice->pay_token}/selesai");

        $this->assertSame(InvoiceStatus::Lunas, $invoice->fresh()->status);
        $this->assertSame(RoomStatus::Terisi, $room->fresh()->status);
        $tenancy = Tenancy::where('tenant_id', $rina->id)->first();
        $this->assertNotNull($tenancy);
        $this->assertSame(TenancyStatus::AkanDatang, $tenancy->status);
        $this->assertSame(ApplicationStatus::Selesai, $application->fresh()->status);

        // Pembayaran ganda (event terlambat) tidak mengubah apa pun.
        $this->post("/simulasi-bayar/{$payment->id}", ['method' => 'QRIS', 'outcome' => 'gagal']);
        $this->assertSame(InvoiceStatus::Lunas, $invoice->fresh()->status);
    }

    public function test_paid_pay_link_shows_no_personal_data(): void
    {
        $invoice = Invoice::where('status', 'lunas')->with('tenant')->first();

        $this->get("/bayar/{$invoice->pay_token}")
            ->assertOk()
            ->assertDontSee($invoice->tenant->firstName())
            ->assertSee('Lunas');
    }

    public function test_tenant_application_rejected_for_gender_mismatch(): void
    {
        $dimas = $this->user('dimas@seatap.test');
        $putri = Property::where('gender_type', 'putri')->where('owner_id', '!=', $this->user('sri@seatap.test')->id)->firstOrFail();
        $type = $putri->roomTypes()->where('available_count', '>', 0)->firstOrFail();

        $this->actingAs($dimas)->post('/akun/pengajuan', [
            'room_type_id' => $type->id,
            'move_in_date' => today()->addDays(5)->toDateString(),
            'cycle_months' => 1,
        ])->assertSessionHasErrors('room_type_id');
    }

    public function test_manual_paid_requires_note_and_marks_invoice(): void
    {
        $sri = $this->user('sri@seatap.test');
        $invoice = Invoice::where('owner_id', $sri->id)->unpaid()->firstOrFail();

        $this->actingAs($sri)->post("/pemilik/tagihan/{$invoice->id}/lunas-manual", ['note' => ''])->assertSessionHasErrors('note');
        $this->actingAs($sri)->post("/pemilik/tagihan/{$invoice->id}/lunas-manual", ['note' => 'Tunai ke penjaga kos'])->assertRedirect();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Lunas, $invoice->status);
        $this->assertSame('manual', $invoice->paid_via);
    }

    public function test_complaint_lifecycle(): void
    {
        $dimas = $this->user('dimas@seatap.test');
        $this->actingAs($dimas)->post('/akun/keluhan', ['category' => 'air', 'title' => 'Air mati', 'description' => 'Air tidak keluar sejak pagi.'])->assertRedirect();
        $complaint = Complaint::where('title', 'Air mati')->firstOrFail();

        $this->actingAs($this->user('sri@seatap.test'))->post("/pemilik/keluhan/{$complaint->id}/status", ['status' => 'diproses', 'message' => 'Segera dicek.'])->assertRedirect();
        $this->assertSame('diproses', $complaint->fresh()->status->value);
        $this->assertSame(2, $complaint->updates()->count());
    }

    public function test_room_status_only_toggles_between_available_and_maintenance(): void
    {
        $sri = $this->user('sri@seatap.test');
        $occupied = Property::where('owner_id', $sri->id)->first()->rooms()->where('status', 'terisi')->firstOrFail();

        $this->actingAs($sri)->patch("/pemilik/kamar/{$occupied->id}/status", ['status' => 'maintenance'])->assertSessionHasErrors('status');
        $this->assertSame(RoomStatus::Terisi, $occupied->fresh()->status);
    }
}
