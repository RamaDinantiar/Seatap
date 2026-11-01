<?php

namespace Tests\Feature;

use App\Actions\Billing\GenerateTenancyInvoices;
use App\Actions\Billing\StartInvoicePayment;
use App\Actions\Rental\ApproveApplication;
use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Complaint;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenancyRateChange;
use App\Models\User;
use App\Payments\PaymentGateway;
use App\Payments\SimulatedGateway;
use App\Support\BillingCalendar;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Skenario kritis yang wajib diuji otomatis (Implementation Plan bagian 6.1). */
class CriticalScenariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.xendit.callback_token' => 'token-rahasia-uji']);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /** Penghunian baru di kamar kosong milik Sri, tanpa tagihan, untuk menguji kalender. */
    private function tenancy(string $start, int $cycle = 1, ?int $cycleAmount = null, ?int $billingDay = null): Tenancy
    {
        $sri = $this->user('sri@seatap.test');
        $room = Room::whereHas('property', fn ($q) => $q->where('owner_id', $sri->id))->where('status', RoomStatus::Tersedia)->firstOrFail();
        $start = CarbonImmutable::parse($start);

        return Tenancy::create([
            'owner_id' => $sri->id,
            'property_id' => $room->property_id,
            'room_id' => $room->id,
            'tenant_id' => $this->user('rina@seatap.test')->id,
            'source' => 'manual',
            'start_date' => $start,
            'status' => TenancyStatus::Aktif,
            'rent_amount' => 1_000_000,
            'billing_cycle_months' => $cycle,
            'cycle_amount' => $cycleAmount ?? 1_000_000 * $cycle,
            'billing_day' => $billingDay ?? $start->day,
            'next_period_start' => $start,
        ]);
    }

    /** @return list<string> */
    private function periodStarts(Tenancy $tenancy): array
    {
        return $tenancy->invoices()->orderBy('period_start')->get()->map(fn (Invoice $i) => $i->period_start->toDateString())->all();
    }

    private function pendingPayment(): Payment
    {
        $invoice = Invoice::where('owner_id', $this->user('sri@seatap.test')->id)->where('status', InvoiceStatus::BelumDibayar)->firstOrFail();

        return app(StartInvoicePayment::class)->handle($invoice);
    }

    /** @param array<string, mixed> $overrides */
    private function webhook(Payment $payment, string $status, array $overrides = [], string $token = 'token-rahasia-uji'): TestResponse
    {
        return $this->postJson('/webhooks/xendit/invoice', [
            'id' => 'inv_'.$payment->id,
            'external_id' => $payment->id,
            'status' => $status,
            'amount' => $payment->amount,
            'paid_amount' => $payment->amount,
            'payment_channel' => 'QRIS',
            ...$overrides,
        ], ['x-callback-token' => $token]);
    }

    // ── Tagihan ──────────────────────────────────────────────────────────

    public function test_billing_day_31_falls_back_to_month_end_then_returns_to_31(): void
    {
        $tenancy = $this->tenancy('2027-01-31');

        app(GenerateTenancyInvoices::class)->forTenancy($tenancy->id, CarbonImmutable::parse('2027-04-05'));

        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31'], $this->periodStarts($tenancy));
        $this->assertSame('2027-02-27', $tenancy->invoices()->orderBy('period_start')->first()->period_end->toDateString());
        $this->assertSame('2027-04-30', $tenancy->fresh()->next_period_start->toDateString());

        // Tahun kabisat: 31 Jan → 29 Feb → 31 Mar.
        $this->assertSame('2028-02-29', BillingCalendar::nextStart(CarbonImmutable::parse('2028-01-31'), 31, 1)->toDateString());
        $this->assertSame('2028-03-31', BillingCalendar::nextStart(CarbonImmutable::parse('2028-02-29'), 31, 1)->toDateString());
    }

    public function test_quarterly_semiannual_and_yearly_cycles(): void
    {
        $quarterly = $this->tenancy('2027-01-31', 3);
        app(GenerateTenancyInvoices::class)->forTenancy($quarterly->id, CarbonImmutable::parse('2027-08-01'));
        $this->assertSame(['2027-01-31', '2027-04-30', '2027-07-31'], $this->periodStarts($quarterly));
        $this->assertSame(3_000_000, $quarterly->invoices()->first()->total_amount);

        $this->assertSame('2027-07-31', BillingCalendar::nextStart(CarbonImmutable::parse('2027-01-31'), 31, 6)->toDateString());

        // Siklus 12 bulan memakai harga tahunan tipe kamar, bukan 12 × bulanan.
        $quarterly->update(['status' => TenancyStatus::Berakhir]);
        $yearly = $this->tenancy('2027-03-15', 12, 10_500_000);
        app(GenerateTenancyInvoices::class)->forTenancy($yearly->id, CarbonImmutable::parse('2028-03-20'));
        $this->assertSame(['2027-03-15', '2028-03-15'], $this->periodStarts($yearly));
        $this->assertSame(10_500_000, $yearly->invoices()->first()->total_amount);
        $this->assertSame('2028-03-14', $yearly->invoices()->orderBy('period_start')->first()->period_end->toDateString());
    }

    public function test_running_invoice_job_twice_creates_one_invoice_per_period(): void
    {
        $tenancy = $this->tenancy(today()->addDays(3)->toDateString());

        $first = app(GenerateTenancyInvoices::class)->forAll();
        $second = app(GenerateTenancyInvoices::class)->forAll();
        $this->artisan('seatap:generate-invoices')->assertSuccessful();

        $this->assertSame(1, $first);
        $this->assertSame(0, $second);
        $this->assertSame(1, $tenancy->invoices()->count());

        // Pengaman terakhir di database: tagihan kedua untuk periode yang sama ditolak.
        $this->expectException(QueryException::class);
        $tenancy->invoices()->first()->replicate(['number', 'pay_token'])->fill(['number' => 'INV-DUP', 'pay_token' => str_repeat('x', 48)])->save();
    }

    public function test_ending_tenancy_mid_period_cancels_later_invoices(): void
    {
        $tenancy = $this->tenancy(today()->subMonths(2)->startOfMonth()->toDateString());
        app(GenerateTenancyInvoices::class)->forTenancy($tenancy->id, today()->addMonths(2));
        $later = $tenancy->invoices()->where('period_start', '>', today())->count();
        $this->assertGreaterThan(0, $later);

        $this->actingAs($this->user('sri@seatap.test'))->post("/pemilik/penghuni/{$tenancy->id}/akhiri", [
            'end_date' => today()->toDateString(), 'reason' => 'pindah_kos',
        ])->assertRedirect();

        $this->assertSame($later, $tenancy->invoices()->where('status', InvoiceStatus::Dibatalkan)->count());
        $this->assertSame(TenancyStatus::Berakhir, $tenancy->fresh()->status);

        // Job tagihan tidak menerbitkan apa pun lagi untuk penghunian yang sudah berakhir.
        $count = $tenancy->invoices()->count();
        app(GenerateTenancyInvoices::class)->forAll(today()->addMonths(6));
        $this->assertSame($count, $tenancy->invoices()->count());
    }

    public function test_rate_change_applies_from_selected_period(): void
    {
        $tenancy = $this->tenancy('2027-01-10');
        TenancyRateChange::create(['tenancy_id' => $tenancy->id, 'rent_amount' => 1_200_000, 'cycle_amount' => 1_200_000, 'effective_from' => '2027-03-10']);

        app(GenerateTenancyInvoices::class)->forTenancy($tenancy->id, CarbonImmutable::parse('2027-04-15'));

        $amounts = $tenancy->invoices()->orderBy('period_start')->pluck('total_amount')->all();
        $this->assertSame([1_000_000, 1_000_000, 1_200_000, 1_200_000], $amounts);
    }

    // ── Pembayaran ───────────────────────────────────────────────────────

    public function test_paid_webhook_delivered_twice_is_processed_once(): void
    {
        $payment = $this->pendingPayment();

        $this->webhook($payment, 'PAID')->assertOk()->assertJson(['message' => 'Diterima.']);
        $paidAt = $payment->invoice->fresh()->paid_at;
        $this->travel(5)->minutes();
        $this->webhook($payment, 'PAID')->assertOk()->assertJson(['message' => 'Event sudah diterima.']);
        // Pengiriman ulang dengan id event berbeda juga tidak memproses ulang (status sudah maju).
        $this->webhook($payment, 'PAID', ['id' => 'inv_retry'])->assertOk();

        $invoice = $payment->invoice->fresh();
        $this->assertSame(InvoiceStatus::Lunas, $invoice->status);
        $this->assertEquals($paidAt, $invoice->paid_at);
        $this->assertSame(2, PaymentWebhookEvent::count());
        $this->assertSame(1, $invoice->payments()->where('status', PaymentStatus::Berhasil)->count());
    }

    public function test_expired_webhook_after_paid_keeps_invoice_paid(): void
    {
        $payment = $this->pendingPayment();

        $this->webhook($payment, 'PAID')->assertOk();
        $this->webhook($payment, 'EXPIRED')->assertOk();

        $this->assertSame(InvoiceStatus::Lunas, $payment->invoice->fresh()->status);
        $this->assertSame(PaymentStatus::Berhasil, $payment->fresh()->status);
    }

    public function test_expired_webhook_reopens_invoice_for_payment(): void
    {
        $payment = $this->pendingPayment();

        $this->webhook($payment, 'EXPIRED')->assertOk();

        $this->assertSame(PaymentStatus::Kedaluwarsa, $payment->fresh()->status);
        $this->assertSame(InvoiceStatus::BelumDibayar, $payment->invoice->fresh()->status);
    }

    public function test_webhook_with_wrong_token_is_rejected_and_not_stored(): void
    {
        $payment = $this->pendingPayment();

        $this->webhook($payment, 'PAID', token: 'salah')->assertUnauthorized();
        $this->postJson('/webhooks/xendit/invoice', ['id' => 'x', 'external_id' => $payment->id, 'status' => 'PAID'])->assertUnauthorized();

        $this->assertSame(0, PaymentWebhookEvent::count());
        $this->assertSame(InvoiceStatus::Pending, $payment->invoice->fresh()->status);
    }

    public function test_webhook_with_different_amount_needs_review(): void
    {
        $payment = $this->pendingPayment();

        $this->webhook($payment, 'PAID', ['paid_amount' => $payment->amount - 1000])->assertOk();

        $this->assertSame(PaymentStatus::PerluDitinjau, $payment->fresh()->status);
        $this->assertNotSame(InvoiceStatus::Lunas, $payment->invoice->fresh()->status);
    }

    public function test_reconciliation_fixes_status_when_webhook_never_arrives(): void
    {
        $payment = $this->pendingPayment();
        // Penyedia palsu hanya mengenal pembayaran ini; pembayaran pending acak dari data demo dibiarkan.
        $this->app->instance(PaymentGateway::class, new class($payment->id) extends SimulatedGateway
        {
            public function __construct(private string $paidId) {}

            public function retrieve(Payment $payment): ?array
            {
                return $payment->id === $this->paidId ? ['status' => 'PAID', 'amount' => $payment->amount, 'method' => 'VA_BCA'] : null;
            }
        });

        $this->artisan('seatap:reconcile-payments')->assertSuccessful();
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status, 'Pembayaran < 30 menit belum disentuh.');

        $this->travel(31)->minutes();
        $this->artisan('seatap:reconcile-payments')->expectsOutput('1 pembayaran diperbarui dari penyedia.')->assertSuccessful();

        $this->assertSame(InvoiceStatus::Lunas, $payment->invoice->fresh()->status);
        $this->assertSame('VA_BCA', $payment->fresh()->method);
    }

    public function test_pay_now_pressed_twice_creates_one_checkout(): void
    {
        $dimas = $this->user('dimas@seatap.test');
        $invoice = Invoice::where('tenant_id', $dimas->id)->where('status', InvoiceStatus::BelumDibayar)->first()
            ?? tap(Invoice::where('tenant_id', $dimas->id)->firstOrFail())->update(['status' => InvoiceStatus::BelumDibayar, 'paid_at' => null]);

        $this->actingAs($dimas)->post("/akun/tagihan/{$invoice->id}/bayar");
        $this->actingAs($dimas)->post("/akun/tagihan/{$invoice->id}/bayar");
        $this->post("/bayar/{$invoice->pay_token}");

        $this->assertSame(1, $invoice->payments()->where('status', PaymentStatus::Pending)->count());
    }

    public function test_paid_pay_link_hides_personal_data(): void
    {
        $invoice = Invoice::where('status', InvoiceStatus::Lunas)->with(['tenant', 'room'])->firstOrFail();

        $this->get("/bayar/{$invoice->pay_token}")
            ->assertOk()
            ->assertDontSee($invoice->tenant->firstName())
            ->assertDontSee($invoice->number)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    // ── Pengajuan dan kamar ──────────────────────────────────────────────

    public function test_two_applications_for_last_room_only_one_can_be_approved(): void
    {
        $sri = $this->user('sri@seatap.test');
        // Data demo memakai pengacakan; pilih pengajuan yang tipe kamarnya masih punya kamar kosong.
        $first = RentalApplication::where('owner_id', $sri->id)->where('status', ApplicationStatus::Diajukan)
            ->whereHas('roomType.rooms', fn ($q) => $q->where('status', RoomStatus::Tersedia))->firstOrFail();
        $room = $first->roomType->rooms()->where('status', RoomStatus::Tersedia)->firstOrFail();
        // Jadikan kamar ini satu-satunya yang tersisa.
        $first->roomType->rooms()->where('status', RoomStatus::Tersedia)->where('id', '!=', $room->id)->update(['status' => RoomStatus::Maintenance]);
        $first->roomType->recalculateCounts();
        $this->assertSame(1, $first->roomType->fresh()->available_count);

        $second = $first->replicate(['number']);
        $second->fill(['number' => 'PSW-UJI-0002', 'applicant_id' => $this->user('dimas@seatap.test')->id])->save();

        $this->actingAs($sri)->post("/pemilik/pengajuan/{$first->id}/setujui", ['room_id' => $room->id, 'hold_hours' => 24])->assertSessionHasNoErrors();
        $this->actingAs($sri)->post("/pemilik/pengajuan/{$second->id}/setujui", ['room_id' => $room->id, 'hold_hours' => 24])->assertSessionHasErrors('room_id');

        $this->assertSame(ApplicationStatus::Disetujui, $first->fresh()->status);
        $this->assertSame(ApplicationStatus::Diajukan, $second->fresh()->status);
        $this->assertSame(0, $first->roomType->fresh()->available_count);

        // Aksi langsung (tanpa HTTP) juga menolak kamar yang sudah dipesan.
        $this->expectException(ValidationException::class);
        app(ApproveApplication::class)->handle($second->fresh(), $room->fresh(), 24);
    }

    public function test_expired_first_invoice_returns_room_to_available(): void
    {
        $sri = $this->user('sri@seatap.test');
        $application = RentalApplication::where('owner_id', $sri->id)->where('status', ApplicationStatus::Diajukan)->firstOrFail();
        $room = $application->roomType->rooms()->where('status', RoomStatus::Tersedia)->firstOrFail();
        $before = $application->roomType->fresh()->available_count;

        $this->actingAs($sri)->post("/pemilik/pengajuan/{$application->id}/setujui", ['room_id' => $room->id, 'hold_hours' => 6]);
        $invoice = $application->fresh()->firstInvoice;
        app(StartInvoicePayment::class)->handle($invoice);
        $this->assertSame($before - 1, $application->roomType->fresh()->available_count);

        $this->artisan('seatap:expire-first-invoices')->expectsOutput('0 tagihan pertama kedaluwarsa.');
        $this->travel(7)->hours();
        $this->artisan('seatap:expire-first-invoices')->expectsOutput('1 tagihan pertama kedaluwarsa.');

        $this->assertSame(InvoiceStatus::Kedaluwarsa, $invoice->fresh()->status);
        $this->assertSame(ApplicationStatus::Kedaluwarsa, $application->fresh()->status);
        $this->assertSame(RoomStatus::Tersedia, $room->fresh()->status);
        $this->assertSame($before, $application->roomType->fresh()->available_count);
        $this->assertSame(0, $invoice->payments()->where('status', PaymentStatus::Pending)->count());
    }

    public function test_male_tenant_cannot_apply_to_female_only_kos(): void
    {
        $dimas = $this->user('dimas@seatap.test');
        $putri = Property::where('gender_type', 'putri')->whereHas('roomTypes', fn ($q) => $q->where('available_count', '>', 0))->firstOrFail();
        $type = $putri->roomTypes()->where('available_count', '>', 0)->firstOrFail();

        $this->actingAs($dimas)->post('/akun/pengajuan', [
            'room_type_id' => $type->id, 'move_in_date' => today()->addDays(5)->toDateString(), 'cycle_months' => 1,
        ])->assertSessionHasErrors('room_type_id');
        $this->assertStringContainsString('khusus Putri', session('errors')->first('room_type_id'));
        $this->assertSame(0, RentalApplication::where('applicant_id', $dimas->id)->where('room_type_id', $type->id)->count());
    }

    public function test_overlapping_tenancies_in_one_room_are_rejected_by_database(): void
    {
        $existing = Tenancy::where('status', TenancyStatus::Aktif)->whereNull('end_date')->firstOrFail();

        try {
            // Di dalam savepoint, seperti kode aplikasi: di PostgreSQL perintah gagal membatalkan seluruh transaksi.
            DB::transaction(fn () => $existing->replicate()->fill(['start_date' => today()->addMonth(), 'tenant_id' => $this->user('rina@seatap.test')->id])->save());
            $this->fail('Penghunian tumpang tindih seharusnya ditolak.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('tenancies_no_overlap', $e->getMessage());
        }

        // Setelah penghunian lama berakhir, kamar boleh dihuni lagi mulai hari sesudahnya.
        $existing->update(['end_date' => today(), 'status' => TenancyStatus::Berakhir]);
        $next = $existing->replicate()->fill(['start_date' => today()->addDay(), 'end_date' => null, 'status' => TenancyStatus::AkanDatang, 'tenant_id' => $this->user('rina@seatap.test')->id]);
        $next->save();
        $this->assertTrue($next->exists);
    }

    // ── Keamanan ─────────────────────────────────────────────────────────

    public function test_owner_routes_are_isolated_between_owners(): void
    {
        $sri = $this->user('sri@seatap.test');
        $budi = $this->user('budi@seatap.test');
        $property = Property::where('owner_id', $sri->id)->firstOrFail();
        $tenancy = Tenancy::where('owner_id', $sri->id)->firstOrFail();
        $invoice = Invoice::where('owner_id', $sri->id)->unpaid()->firstOrFail();
        $room = $property->rooms()->where('status', RoomStatus::Tersedia)->firstOrFail();
        $application = RentalApplication::where('owner_id', $sri->id)->where('status', ApplicationStatus::Diajukan)->firstOrFail();
        $complaint = Complaint::where('owner_id', $sri->id)->firstOrFail();
        $expense = Expense::where('owner_id', $sri->id)->firstOrFail();

        $requests = [
            ['GET', "/pemilik/properti/{$property->id}", []],
            ['POST', "/pemilik/properti/{$property->id}/tipe-kamar", ['name' => 'X', 'monthly_price' => 900000]],
            ['PATCH', "/pemilik/kamar/{$room->id}/status", ['status' => 'maintenance']],
            ['POST', "/pemilik/pengajuan/{$application->id}/setujui", ['room_id' => $room->id, 'hold_hours' => 24]],
            ['POST', "/pemilik/pengajuan/{$application->id}/tolak", ['reason' => 'kamar_penuh']],
            ['GET', "/pemilik/penghuni/{$tenancy->id}", []],
            ['POST', "/pemilik/penghuni/{$tenancy->id}/akhiri", ['end_date' => today()->toDateString(), 'reason' => 'lainnya']],
            ['POST', "/pemilik/tagihan/{$invoice->id}/lunas-manual", ['note' => 'tunai']],
            ['POST', "/pemilik/tagihan/{$invoice->id}/batal", ['reason' => 'salah']],
            ['POST', "/pemilik/tagihan/{$invoice->id}/kirim-ulang", []],
            ['DELETE', "/pemilik/pengeluaran/{$expense->id}", []],
            ['POST', "/pemilik/keluhan/{$complaint->id}/status", ['status' => 'diproses']],
        ];

        foreach ($requests as [$method, $uri, $data]) {
            $status = $this->actingAs($budi)->call($method, $uri, $data)->getStatusCode();
            $this->assertContains($status, [403, 404], "{$method} {$uri} mengembalikan {$status}");
        }

        // Tidak ada data Sri yang berubah.
        $this->assertSame(RoomStatus::Tersedia, $room->fresh()->status);
        $this->assertSame(ApplicationStatus::Diajukan, $application->fresh()->status);
        $this->assertNotSame(InvoiceStatus::Lunas, $invoice->fresh()->status);
        $this->assertNull($tenancy->fresh()->end_date);
        $this->assertNotNull($expense->fresh());
    }

    public function test_tenant_routes_are_isolated_between_tenants(): void
    {
        $dimas = $this->user('dimas@seatap.test');
        $rina = $this->user('rina@seatap.test');
        $invoice = Invoice::where('tenant_id', $dimas->id)->firstOrFail();
        $complaint = Complaint::where('tenant_id', $dimas->id)->firstOrFail();
        $otherApplication = RentalApplication::where('applicant_id', '!=', $rina->id)->firstOrFail();

        $requests = [
            ['GET', "/akun/tagihan/{$invoice->id}"],
            ['POST', "/akun/tagihan/{$invoice->id}/bayar"],
            ['GET', "/akun/keluhan/{$complaint->id}"],
            ['POST', "/akun/keluhan/{$complaint->id}/batal"],
            ['POST', "/akun/pengajuan/{$otherApplication->id}/batal"],
        ];

        foreach ($requests as [$method, $uri]) {
            $status = $this->actingAs($rina)->call($method, $uri)->getStatusCode();
            $this->assertContains($status, [403, 404], "{$method} {$uri} mengembalikan {$status}");
        }

        $this->assertSame(0, $invoice->payments()->where('status', PaymentStatus::Pending)->where('created_at', '>', now()->subMinute())->count());
    }

    public function test_complaint_photo_signed_urls_expire(): void
    {
        $this->markTestSkipped('Unggah foto keluhan belum dibuat (menunggu penyimpanan Cloudflare R2). Uji ini diaktifkan bersama fiturnya.');
    }
}
