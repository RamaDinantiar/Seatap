<?php

namespace Tests\Feature;

use App\Actions\Billing\StartInvoicePayment;
use App\Actions\Payments\OwnerPaymentAccount;
use App\Actions\Property\PropertyVerification;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\User;
use App\Payments\PaymentGateway;
use App\Payments\XenditGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Integrasi Xendit (TRD 7) diuji dengan Http::fake — tanpa kunci sungguhan dan tanpa jaringan.
 * Bentuk respons mengikuti dokumentasi Invoice API v2 dan xenPlatform Accounts v2.
 */
class XenditIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        config([
            'services.xendit.secret_key' => 'xnd_development_uji',
            'services.xendit.callback_token' => 'token-uji',
            'services.xendit.platform' => false,
        ]);
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
    }

    private function invoice(): Invoice
    {
        return Invoice::where('owner_id', $this->sri->id)->where('status', InvoiceStatus::BelumDibayar)->firstOrFail();
    }

    /** @param array<string, mixed> $invoiceStatus */
    private function fakeXendit(array $invoiceStatus = ['status' => 'PENDING'], string $accountStatus = 'INVITED'): void
    {
        Http::fake([
            'api.xendit.co/v2/invoices' => fn (Request $r) => Http::response([
                'id' => 'xinv_123', 'external_id' => $r['external_id'], 'status' => 'PENDING', 'amount' => $r['amount'],
                'invoice_url' => 'https://checkout-staging.xendit.co/web/xinv_123', 'expiry_date' => now()->addDay()->toIso8601String(),
            ]),
            'api.xendit.co/v2/invoices/*' => fn () => Http::response(['id' => 'xinv_123', ...$invoiceStatus]),
            'api.xendit.co/v2/accounts' => Http::response(['id' => 'acc_sri', 'type' => 'MANAGED', 'status' => 'INVITED']),
            'api.xendit.co/v2/accounts/*' => Http::response(['id' => 'acc_sri', 'type' => 'MANAGED', 'status' => $accountStatus]),
        ]);
    }

    public function test_secret_key_switches_the_gateway_from_simulation_to_xendit(): void
    {
        $this->assertInstanceOf(XenditGateway::class, app(PaymentGateway::class));

        config(['services.xendit.secret_key' => null]);
        $this->assertNotInstanceOf(XenditGateway::class, app(PaymentGateway::class));
    }

    public function test_paying_creates_a_xendit_invoice_and_redirects_to_its_checkout(): void
    {
        $this->fakeXendit();
        $invoice = $this->invoice();

        $this->post("/bayar/{$invoice->pay_token}")->assertRedirect('https://checkout-staging.xendit.co/web/xinv_123');

        $payment = $invoice->payments()->firstOrFail();
        $this->assertSame('xendit', $payment->provider);
        $this->assertSame('xinv_123', $payment->provider_invoice_id);

        Http::assertSent(function (Request $r) use ($invoice, $payment) {
            return $r->url() === 'https://api.xendit.co/v2/invoices'
                && $r->hasHeader('Authorization', 'Basic '.base64_encode('xnd_development_uji:'))
                && ! $r->hasHeader('for-user-id')
                && $r['external_id'] === $payment->id
                && $r['amount'] === $invoice->total_amount
                && $r['currency'] === 'IDR'
                && $r['invoice_duration'] === 86_400
                && $r['success_redirect_url'] === route('pay.done', $invoice->pay_token);
        });

        // Bayar ulang selama checkout masih berlaku memakai invoice yang sama (TRD 7.3).
        $this->post("/bayar/{$invoice->pay_token}")->assertRedirect('https://checkout-staging.xendit.co/web/xinv_123');
        Http::assertSentCount(1);
    }

    public function test_webhook_is_verified_against_the_api_before_marking_paid(): void
    {
        $invoice = $this->invoice();
        $this->fakeXendit(['status' => 'PAID', 'amount' => $invoice->total_amount, 'paid_amount' => $invoice->total_amount, 'payment_method' => 'BANK_TRANSFER', 'payment_channel' => 'BCA']);
        $payment = app(StartInvoicePayment::class)->handle($invoice);

        $this->postJson('/webhooks/xendit/invoice', ['id' => 'xinv_123', 'external_id' => $payment->id, 'status' => 'PAID'], ['x-callback-token' => 'token-uji'])->assertOk();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Berhasil, $payment->status);
        $this->assertSame('VA_BCA', $payment->method);
        $this->assertSame(InvoiceStatus::Lunas, $payment->invoice->status);
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_ends_with($r->url(), '/v2/invoices/xinv_123'));
    }

    public function test_forged_paid_webhook_is_ignored_when_xendit_says_pending(): void
    {
        $this->fakeXendit(['status' => 'PENDING', 'amount' => 1]);
        $payment = app(StartInvoicePayment::class)->handle($this->invoice());

        $this->postJson('/webhooks/xendit/invoice', ['id' => 'xinv_123', 'external_id' => $payment->id, 'status' => 'PAID', 'paid_amount' => $payment->amount], ['x-callback-token' => 'token-uji'])->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_xenplatform_requires_an_active_sub_account_and_routes_funds_to_it(): void
    {
        config(['services.xendit.platform' => true]);
        $this->fakeXendit(accountStatus: 'LIVE');
        $this->sri->ownerProfile()->update(['xendit_sub_account_id' => null, 'kyc_status' => 'belum_dibuat']);
        $invoice = $this->invoice();

        // Belum aktif: penghuni mendapat pesan, tidak ada pembayaran tercatat.
        $this->from("/bayar/{$invoice->pay_token}")->post("/bayar/{$invoice->pay_token}")
            ->assertRedirect("/bayar/{$invoice->pay_token}")->assertSessionHas('toast.type', 'error');
        $this->assertSame(0, $invoice->payments()->count());
        $this->assertSame(InvoiceStatus::BelumDibayar, $invoice->fresh()->status);

        // Pemilik mengaktifkan → sub-akun MANAGED dibuat, menunggu verifikasi via email Xendit.
        $this->actingAs($this->sri)->post('/pemilik/pembayaran/aktifkan')->assertSessionHasNoErrors();
        $profile = $this->sri->ownerProfile()->first();
        $this->assertSame('acc_sri', $profile->xendit_sub_account_id);
        $this->assertSame('menunggu_verifikasi', $profile->kyc_status);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.xendit.co/v2/accounts' && $r['email'] === 'sri@seatap.test' && $r['type'] === 'MANAGED');

        // Webhook akun → status diambil ulang dari API (LIVE) → aktif.
        $this->postJson('/webhooks/xendit/account', ['event' => 'account.updated', 'data' => ['id' => 'acc_sri', 'status' => 'LIVE']], ['x-callback-token' => 'salah'])->assertUnauthorized();
        $this->postJson('/webhooks/xendit/account', ['event' => 'account.updated', 'data' => ['id' => 'acc_sri', 'status' => 'LIVE']], ['x-callback-token' => 'token-uji'])->assertOk();
        $this->assertSame('aktif', $profile->fresh()->kyc_status);

        $payment = app(StartInvoicePayment::class)->handle($invoice->fresh());
        $this->assertSame('acc_sri', $payment->provider_account_id);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.xendit.co/v2/invoices' && $r->hasHeader('for-user-id', 'acc_sri'));

        // Cek status invoice juga memakai sub-akun yang sama.
        app(PaymentGateway::class)->retrieve($payment);
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_contains($r->url(), '/v2/invoices/') && $r->hasHeader('for-user-id', 'acc_sri'));
    }

    public function test_hourly_sync_updates_pending_sub_accounts(): void
    {
        config(['services.xendit.platform' => true]);
        $this->fakeXendit(accountStatus: 'SUSPENDED');
        $this->sri->ownerProfile()->update(['xendit_sub_account_id' => 'acc_sri', 'kyc_status' => 'menunggu_verifikasi']);

        $this->assertSame(1, app(OwnerPaymentAccount::class)->syncPending());
        $this->assertSame('ditangguhkan', $this->sri->ownerProfile()->value('kyc_status'));
    }

    public function test_simulation_mode_activates_instantly_and_does_not_block_submission(): void
    {
        config(['services.xendit.secret_key' => null]);
        Http::fake();
        $this->sri->ownerProfile()->update(['xendit_sub_account_id' => null, 'kyc_status' => 'belum_dibuat']);

        $property = Property::where('owner_id', $this->sri->id)->firstOrFail();
        $this->assertNotContains('Aktifkan akun pembayaran online terlebih dahulu.', app(PropertyVerification::class)->missingRequirements($property));

        $this->actingAs($this->sri)->post('/pemilik/pembayaran/aktifkan');
        $this->assertSame('aktif', $this->sri->ownerProfile()->value('kyc_status'));
        Http::assertNothingSent();

        config(['services.xendit.secret_key' => 'xnd_development_uji', 'services.xendit.platform' => true]);
        $this->sri->ownerProfile()->update(['kyc_status' => 'menunggu_verifikasi']);
        $this->assertContains('Aktifkan akun pembayaran online terlebih dahulu.', app(PropertyVerification::class)->missingRequirements($property->fresh()));
    }

    public function test_xendit_method_codes_map_to_seatap_labels(): void
    {
        $this->assertSame('VA_MANDIRI', XenditGateway::methodCode('BANK_TRANSFER', 'MANDIRI'));
        $this->assertSame('QRIS', XenditGateway::methodCode('QR_CODE', 'QRIS'));
        $this->assertSame('SHOPEEPAY', XenditGateway::methodCode('EWALLET', 'SHOPEEPAY'));
        $this->assertNull(XenditGateway::methodCode(null, null));
    }
}
