<?php

namespace Tests\Concerns;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** Alur daftar → kode OTP → masuk, dengan email yang dipalsukan agar kodenya bisa dibaca. */
trait RegistersWithOtp
{
    /** Kode terakhir yang dikirim lewat email (Mail::fake() harus aktif). */
    protected function lastOtpCode(): string
    {
        $code = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return (string) $code;
    }

    /** @param  array<string, string>  $input */
    protected function registerInput(array $input = []): array
    {
        return [
            'account_type' => 'penyewa', 'name' => 'Calon Penghuni', 'contact' => 'calon@contoh.test',
            'password' => 'Rahasia#123', 'password_confirmation' => 'Rahasia#123', 'terms' => '1',
            ...$input,
        ];
    }

    /** Daftar lalu verifikasi OTP; pengguna belum masuk. */
    protected function registerAndVerify(array $input = []): User
    {
        Mail::fake();
        $input = $this->registerInput($input);

        $this->post('/register', $input)->assertRedirect('/verifikasi');
        $this->post('/verifikasi', ['code' => $this->lastOtpCode()])->assertSessionHasNoErrors();

        return User::where('email', $input['contact'])->firstOrFail();
    }
}
