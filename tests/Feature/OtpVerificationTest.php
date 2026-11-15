<?php

namespace Tests\Feature;

use App\Models\NotificationLog;
use App\Models\User;
use App\Support\Otp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\RegistersWithOtp;
use Tests\TestCase;

/** Verifikasi OTP email/WhatsApp setelah daftar: akun baru belum boleh masuk sebelum kodenya benar. */
class OtpVerificationTest extends TestCase
{
    use RefreshDatabase, RegistersWithOtp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00:00');
        $this->withoutVite();
        Mail::fake();
    }

    public function test_registration_does_not_log_in_and_sends_code_by_email(): void
    {
        $this->post('/register', $this->registerInput())->assertRedirect('/verifikasi');

        $this->assertGuest();
        $user = User::where('email', 'calon@contoh.test')->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $user->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->lastOtpCode());

        $this->get('/verifikasi')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/verify')
            ->where('channel', 'email')
            ->where('length', 6)
            ->where('verified', false)
            ->where('destination', fn (string $d) => str_ends_with($d, '@contoh.test') && ! str_contains($d, 'calon@')));
    }

    public function test_phone_registration_queues_whatsapp_code(): void
    {
        $this->post('/register', $this->registerInput(['contact' => '081234567890']))->assertRedirect('/verifikasi');

        $log = NotificationLog::where('template', Otp::WA_TEMPLATE)->firstOrFail();
        $this->assertSame('+6281234567890', $log->destination);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $log->params[0]);
        Mail::assertNothingSent();

        $this->get('/verifikasi')->assertInertia(fn (AssertableInertia $page) => $page->where('channel', 'whatsapp')->where('destination', '0812-xxxx-7890'));
    }

    public function test_correct_code_verifies_then_login_works_and_leads_to_onboarding(): void
    {
        $user = $this->registerAndVerify();

        $this->assertSame('aktif', $user->fresh()->status);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->phone_verified_at);

        // Halaman masuk menampilkan pesan sukses sekali saja.
        $this->get('/masuk')->assertInertia(fn (AssertableInertia $page) => $page->where('status', 'Akun Anda sudah terverifikasi. Silakan masuk.'));
        $this->get('/masuk')->assertInertia(fn (AssertableInertia $page) => $page->where('status', null));

        $this->post('/login', ['login' => 'calon@contoh.test', 'password' => 'Rahasia#123'])->assertRedirect('/mulai');
        $this->assertAuthenticatedAs($user);
    }

    public function test_phone_registration_marks_phone_verified(): void
    {
        $this->post('/register', $this->registerInput(['contact' => '081234567890']))->assertRedirect('/verifikasi');
        $code = (string) NotificationLog::where('template', Otp::WA_TEMPLATE)->firstOrFail()->params[0];

        $this->post('/verifikasi', ['code' => $code])->assertSessionHasNoErrors();

        $user = User::where('phone', '+6281234567890')->firstOrFail();
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->email_verified_at);
    }

    public function test_unverified_account_cannot_log_in_and_is_sent_to_the_code_page(): void
    {
        $this->post('/register', $this->registerInput())->assertRedirect('/verifikasi');
        $this->post('/verifikasi', ['code' => '000000']);
        $this->get('/masuk'); // meninggalkan proses OTP

        $this->post('/login', ['login' => 'calon@contoh.test', 'password' => 'Rahasia#123'])
            ->assertRedirect('/verifikasi')
            ->assertSessionHasErrors('login');
        $this->assertGuest();

        // Kata sandi salah tetap pesan umum biasa, bukan jalan masuk ke halaman kode.
        $this->post('/login', ['login' => 'calon@contoh.test', 'password' => 'salah-salah1'])->assertSessionHasErrors('login');
    }

    public function test_wrong_code_counts_attempts_then_locks_until_a_new_code(): void
    {
        $this->post('/register', $this->registerInput());
        $good = $this->lastOtpCode();
        $wrong = $good === '111111' ? '222222' : '111111';

        $this->post('/verifikasi', ['code' => $wrong])->assertSessionHasErrors(['code' => 'Kode tidak sesuai. 4 kesempatan lagi.']);
        $this->post('/verifikasi', ['code' => $wrong])->assertSessionHasErrors(['code' => 'Kode tidak sesuai. 3 kesempatan lagi.']);
        $this->post('/verifikasi', ['code' => $wrong]);
        $this->post('/verifikasi', ['code' => $wrong]);
        $this->post('/verifikasi', ['code' => $wrong])->assertSessionHasErrors(['code' => 'Terlalu banyak percobaan. Minta kode baru.']);

        // Setelah terkunci, kode yang benar pun tidak berlaku sampai ada kode baru.
        $this->post('/verifikasi', ['code' => $good])->assertSessionHasErrors(['code' => 'Kode sudah kedaluwarsa. Minta kode baru.']);
        $this->assertSame('menunggu_verifikasi', User::where('email', 'calon@contoh.test')->firstOrFail()->status);
    }

    public function test_code_expires_after_ten_minutes(): void
    {
        $this->post('/register', $this->registerInput());
        $code = $this->lastOtpCode();

        $this->travel(11)->minutes();

        $this->post('/verifikasi', ['code' => $code])->assertSessionHasErrors(['code' => 'Kode sudah kedaluwarsa. Minta kode baru.']);
    }

    public function test_code_must_be_six_digits(): void
    {
        $this->post('/register', $this->registerInput());

        $this->post('/verifikasi', ['code' => '12ab'])->assertSessionHasErrors('code');
        $this->post('/verifikasi', [])->assertSessionHasErrors('code');
    }

    public function test_resend_has_a_cooldown_and_hourly_cap(): void
    {
        $this->post('/register', $this->registerInput());

        $this->post('/verifikasi/kirim-ulang')->assertSessionHasErrors('resend');
        Mail::assertSentCount(1);

        $this->travel(31)->seconds();
        $this->post('/verifikasi/kirim-ulang')->assertSessionHasNoErrors();
        Mail::assertSentCount(2);
        $oldCode = $this->lastOtpCode();

        // Kode lama tidak berlaku lagi setelah kode baru terbit.
        foreach (range(1, 3) as $i) {
            $this->travel(31)->seconds();
            $this->post('/verifikasi/kirim-ulang')->assertSessionHasNoErrors();
        }
        Mail::assertSentCount(5);

        // Kiriman ke-6 dalam satu jam ditolak.
        $this->travel(31)->seconds();
        $this->post('/verifikasi/kirim-ulang')->assertSessionHasErrors('resend');
        Mail::assertSentCount(5);
        $this->assertNotSame('', $oldCode);
    }

    public function test_only_the_newest_code_is_valid(): void
    {
        $this->post('/register', $this->registerInput());
        $first = $this->lastOtpCode();

        $this->travel(31)->seconds();
        $this->post('/verifikasi/kirim-ulang');
        $second = $this->lastOtpCode();

        if ($first !== $second) {
            $this->post('/verifikasi', ['code' => $first])->assertSessionHasErrors('code');
        }
        $this->post('/verifikasi', ['code' => $second])->assertSessionHasNoErrors();
        $this->assertSame('aktif', User::where('email', 'calon@contoh.test')->firstOrFail()->status);
    }

    public function test_code_page_without_a_pending_signup_redirects_to_login(): void
    {
        $this->get('/verifikasi')->assertRedirect('/masuk');
        $this->post('/verifikasi', ['code' => '123456'])->assertRedirect('/masuk');
        $this->post('/verifikasi/kirim-ulang')->assertRedirect('/masuk');
    }

    public function test_registering_again_replaces_an_unverified_account_with_the_same_contact(): void
    {
        $this->post('/register', $this->registerInput(['name' => 'Penyusup']))->assertRedirect('/verifikasi');
        $this->assertSame('Penyusup', User::where('email', 'calon@contoh.test')->firstOrFail()->name);

        // Pemilik email yang sebenarnya tidak terkunci oleh pendaftaran palsu yang tak pernah diverifikasi.
        $this->post('/register', $this->registerInput(['name' => 'Pemilik Asli']))->assertRedirect('/verifikasi');
        $this->assertSame(1, User::where('email', 'calon@contoh.test')->count());
        $this->assertSame('Pemilik Asli', User::where('email', 'calon@contoh.test')->firstOrFail()->name);

        // Sebaliknya, akun yang sudah terverifikasi tidak bisa ditimpa.
        $this->post('/verifikasi', ['code' => $this->lastOtpCode()]);
        $this->post('/register', $this->registerInput(['name' => 'Penimpa']))->assertSessionHasErrors('contact');
        $this->assertSame('Pemilik Asli', User::where('email', 'calon@contoh.test')->firstOrFail()->name);
    }
}
