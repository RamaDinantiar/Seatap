<?php

namespace Tests\Feature;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\RegistersWithOtp;
use Tests\TestCase;

/** Keamanan akun pengguna: kebijakan kata sandi, kebocoran akun, dan pencabutan sesi. */
class AccountSecurityTest extends TestCase
{
    use RefreshDatabase, RegistersWithOtp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Mail::fake();
    }

    /** @return array<string, array{string, string}> */
    public static function weakPasswords(): array
    {
        return [
            'tanpa huruf besar' => ['rahasia#123', 'huruf besar dan huruf kecil'],
            'tanpa huruf kecil' => ['RAHASIA#123', 'huruf besar dan huruf kecil'],
            'tanpa angka' => ['Rahasia#abc', 'angka'],
            'tanpa simbol' => ['Rahasia1234', 'simbol'],
            'terlalu pendek' => ['Ra#1', 'minimal 8 karakter'],
            'terlalu panjang' => [str_repeat('Aa#1', 19), 'maksimal 72 karakter'],
        ];
    }

    #[DataProvider('weakPasswords')]
    public function test_registration_rejects_weak_passwords_in_indonesian(string $password, string $messagePart): void
    {
        $this->post('/register', $this->registerInput(['password' => $password, 'password_confirmation' => $password]))
            ->assertSessionHasErrors('password');

        $this->assertStringContainsString($messagePart, mb_strtolower(session('errors')->first('password')));
        $this->assertNull(User::where('email', 'calon@contoh.test')->first());
    }

    public function test_registration_accepts_a_strong_password_with_a_symbol(): void
    {
        $this->post('/register', $this->registerInput(['password' => 'Rahasia#123', 'password_confirmation' => 'Rahasia#123']))
            ->assertSessionHasNoErrors()->assertRedirect('/verifikasi');
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->post('/register', $this->registerInput(['password_confirmation' => 'Rahasia#124']))
            ->assertSessionHasErrors('password');
    }

    public function test_login_still_works_for_accounts_with_older_weaker_passwords(): void
    {
        // Kebijakan hanya berlaku saat membuat/mengganti sandi; akun lama tidak terkunci.
        $this->post('/login', ['login' => 'sri@seatap.test', 'password' => 'password1'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_reset_password_also_enforces_the_policy(): void
    {
        $user = User::where('email', 'sri@seatap.test')->firstOrFail();
        $token = Password::createToken($user);

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'lemah12345', 'password_confirmation' => 'lemah12345'])
            ->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Baru#Sandi9', 'password_confirmation' => 'Baru#Sandi9'])
            ->assertSessionHasNoErrors();
    }

    public function test_forgot_password_does_not_reveal_whether_an_email_is_registered(): void
    {
        $known = $this->post('/forgot-password', ['email' => 'sri@seatap.test']);
        $known->assertSessionHasNoErrors();
        $knownStatus = session('status');

        $this->flushSession();
        $this->post('/forgot-password', ['email' => 'tidak-ada@seatap.test'])->assertSessionHasNoErrors();

        // Pesan netral di halaman; yang berbeda hanya apakah email benar-benar terkirim.
        $this->assertNotEmpty($knownStatus);
        $this->assertNotEmpty(session('status'));
    }

    public function test_resetting_the_password_signs_out_every_other_session_and_remember_token(): void
    {
        config(['session.driver' => 'database']);
        $user = User::where('email', 'sri@seatap.test')->firstOrFail();
        $user->forceFill(['remember_token' => 'token-lama'])->save();

        DB::table('sessions')->insert([
            ['id' => 'sesi-sri-1', 'user_id' => $user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'a', 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesi-sri-2', 'user_id' => $user->id, 'ip_address' => '2.2.2.2', 'user_agent' => 'b', 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesi-orang-lain', 'user_id' => User::where('email', 'budi@seatap.test')->value('id'), 'ip_address' => '3.3.3.3', 'user_agent' => 'c', 'payload' => '', 'last_activity' => time()],
        ]);

        app(ResetUserPassword::class)->reset($user, ['password' => 'Baru#Sandi9', 'password_confirmation' => 'Baru#Sandi9']);

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('id', 'sesi-orang-lain')->count());
        $this->assertNotSame('token-lama', $user->fresh()->remember_token);
    }
}
