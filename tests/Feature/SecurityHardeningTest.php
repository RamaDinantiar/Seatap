<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\User;
use App\Notifications\InAppAlert;
use App\Payments\PaymentUnavailableException;
use App\Payments\SimulatedGateway;
use App\Support\Spreadsheet;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/** Regresi untuk temuan audit keamanan 1 Nov 2026. */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_invalid_phone_login_does_not_match_accounts_without_a_phone(): void
    {
        // Akun tanpa nomor HP dengan kata sandi yang diketahui penyerang.
        User::create(['account_type' => 'penyewa', 'name' => 'Tanpa HP', 'email' => 'tanpa-hp@contoh.test', 'password' => bcrypt('Rahasia#123')]);

        foreach (['123', '0000', '99 99'] as $login) {
            $this->post('/login', ['login' => $login, 'password' => 'Rahasia#123'])->assertSessionHasErrors('login');
            $this->assertGuest();
        }
    }

    public function test_login_is_limited_per_account_across_ips(): void
    {

        foreach (range(1, 20) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post('/login', ['login' => 'dimas@seatap.test', 'password' => 'salah'.$i]);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->post('/login', ['login' => 'dimas@seatap.test', 'password' => 'password1'])
            ->assertSessionHasErrors(['login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 60 menit.']);
        $this->assertGuest();
    }

    public function test_register_and_forgot_password_are_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/forgot-password', ['email' => 'korban@contoh.test']);
        }
        $this->post('/forgot-password', ['email' => 'korban@contoh.test'])->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.']);

        foreach (range(1, 5) as $i) {
            $this->post('/register', ['name' => 'x', 'contact' => "spam{$i}@contoh.test", 'password' => 'abc', 'account_type' => 'penyewa']);
        }
        $this->post('/register', ['name' => 'x', 'contact' => 'spam6@contoh.test', 'password' => 'abc', 'account_type' => 'penyewa'])
            ->assertSessionHasErrors(['contact' => 'Terlalu banyak percobaan. Coba lagi dalam 10 menit.']);
    }

    public function test_simulated_payments_are_refused_in_production(): void
    {
        $invoice = Invoice::where('status', InvoiceStatus::BelumDibayar)->firstOrFail();
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(PaymentUnavailableException::class);
        app(SimulatedGateway::class)->createCheckout($invoice, $invoice->payments()->make(['amount' => 1]));
    }

    public function test_expired_pay_link_cannot_start_a_payment(): void
    {
        $invoice = Invoice::where('status', InvoiceStatus::BelumDibayar)->firstOrFail();
        $invoice->update(['pay_token_expires_at' => now()->subDay()]);

        $this->post("/bayar/{$invoice->pay_token}")->assertNotFound();
        $this->assertSame(0, $invoice->payments()->count());
    }

    public function test_spreadsheet_text_is_never_written_as_a_formula(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        Spreadsheet::save($path, ['S' => ['headers' => ['Nama'], 'rows' => [['=HYPERLINK("http://jahat.test","klik")'], ['+62812'], ['-1+1'], ['@SUM(A1)'], ['Budi']]]]);

        $reader = new Reader;
        $reader->open($path);
        $values = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values[] = $row->getCells()[0]->getValue();
            }
        }
        $reader->close();

        $this->assertSame(['Nama', '\'=HYPERLINK("http://jahat.test","klik")', "'+62812", "'-1+1", "'@SUM(A1)", 'Budi'], $values);
        $this->assertStringNotContainsString('<f>', (string) shell_exec('unzip -p '.escapeshellarg($path).' xl/worksheets/sheet1.xml'));
    }

    public function test_notification_links_cannot_redirect_to_other_sites(): void
    {
        $sri = User::where('email', 'sri@seatap.test')->firstOrFail();
        $sri->notify(new InAppAlert('info', 'x', 'y', url('/').'.jahat.test/curi'));
        $sri->notify(new InAppAlert('info', 'x', 'y', '//jahat.test'));

        foreach ($sri->notifications()->pluck('id') as $id) {
            $this->actingAs($sri)->get("/pemilik/notifikasi/{$id}")->assertRedirect(route('owner.dashboard'));
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; object-src 'none'; base-uri 'self'");
    }

    public function test_inactive_properties_cannot_be_newly_favorited(): void
    {
        $rina = User::where('email', 'rina@seatap.test')->firstOrFail();
        $property = Property::whereNotIn('id', $rina->favorites()->pluck('properties.id'))->firstOrFail();
        $property->update(['status' => 'nonaktif']);

        $this->actingAs($rina)->post("/akun/favorit/{$property->id}")->assertNotFound();

        // Favorit lama tetap bisa dihapus walau propertinya sudah tidak tayang.
        $saved = $rina->favorites()->firstOrFail();
        $saved->update(['status' => 'nonaktif']);
        $this->post("/akun/favorit/{$saved->id}")->assertRedirect();
        $this->assertFalse($rina->favorites()->whereKey($saved->id)->exists());
    }
}
