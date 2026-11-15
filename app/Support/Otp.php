<?php

namespace App\Support;

use App\Mail\OtpMail;
use App\Models\User;
use App\Notifications\WhatsAppOutbox;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Kode OTP 6 digit untuk memastikan email atau nomor WhatsApp pendaftar memang miliknya sebelum akun dipakai masuk.
 *
 * Kode tidak disimpan polos: hanya hash HMAC-nya, di cache dengan masa berlaku. Setiap kode punya batas percobaan,
 * dan permintaan kirim ulang dibatasi jeda 30 detik serta 5 kiriman per jam per akun.
 */
class Otp
{
    public const LENGTH = 6;

    public const TTL_SECONDS = 600;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 30;

    public const MAX_SENDS_PER_HOUR = 5;

    public const WA_TEMPLATE = 'kode_verifikasi';

    public function __construct(private WhatsAppOutbox $outbox) {}

    /** Saluran pengiriman: email bila akun didaftarkan dengan email, selain itu WhatsApp. */
    public static function channel(User $user): string
    {
        return $user->email ? 'email' : 'whatsapp';
    }

    /** Tujuan yang ditampilkan ke pengguna, tersamar. */
    public static function maskedDestination(User $user): string
    {
        if (self::channel($user) === 'whatsapp') {
            return Phone::mask($user->phone);
        }

        [$name, $domain] = explode('@', (string) $user->email, 2) + [1 => ''];

        return substr($name, 0, 1).str_repeat('•', max(2, min(6, strlen($name) - 1))).'@'.$domain;
    }

    /**
     * Terbitkan dan kirim kode baru. Mengembalikan false bila masih dalam jeda atau batas per jam sudah habis;
     * `$wait` terisi jumlah detik yang harus ditunggu.
     */
    public function send(User $user, ?int &$wait = null): bool
    {
        $current = Cache::get($this->key($user));
        $since = $current ? (int) (now()->timestamp - $current['sent_at']) : null;

        if ($since !== null && $since < self::RESEND_SECONDS) {
            $wait = self::RESEND_SECONDS - $since;

            return false;
        }

        $hourly = 'otp-send|'.$user->id;
        if (RateLimiter::tooManyAttempts($hourly, self::MAX_SENDS_PER_HOUR)) {
            $wait = (int) RateLimiter::availableIn($hourly);

            return false;
        }
        RateLimiter::hit($hourly, 3600);

        $code = str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);

        Cache::put($this->key($user), [
            'hash' => $this->hash($user, $code),
            'attempts' => 0,
            'sent_at' => now()->timestamp,
            // Hanya di lokal/e2e: pengiriman email/WhatsApp belum tersambung, jadi kode ditampilkan di halaman.
            'plain' => self::exposesCode() ? $code : null,
        ], self::TTL_SECONDS);

        $this->deliver($user, $code);

        return true;
    }

    /** Pastikan ada kode yang masih berlaku; kirim yang baru bila belum ada. */
    public function ensureActive(User $user): void
    {
        if (! Cache::has($this->key($user))) {
            $this->send($user);
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function verify(User $user, string $input): array
    {
        $entry = Cache::get($this->key($user));

        if (! $entry) {
            return ['ok' => false, 'message' => 'Kode sudah kedaluwarsa. Minta kode baru.'];
        }

        if (hash_equals($entry['hash'], $this->hash($user, $input))) {
            Cache::forget($this->key($user));

            return ['ok' => true, 'message' => ''];
        }

        $entry['attempts']++;

        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($this->key($user));

            return ['ok' => false, 'message' => 'Terlalu banyak percobaan. Minta kode baru.'];
        }

        Cache::put($this->key($user), $entry, self::TTL_SECONDS);
        $left = self::MAX_ATTEMPTS - $entry['attempts'];

        return ['ok' => false, 'message' => "Kode tidak sesuai. {$left} kesempatan lagi."];
    }

    /** Lingkungan yang boleh menampilkan kode di halaman (tidak pernah produksi atau staging). */
    public static function exposesCode(): bool
    {
        return app()->environment('local', 'e2e');
    }

    /** Kode polos untuk ditampilkan di lingkungan lokal/e2e saja. */
    public function localCode(User $user): ?string
    {
        return self::exposesCode() ? (Cache::get($this->key($user))['plain'] ?? null) : null;
    }

    private function deliver(User $user, string $code): void
    {
        if (self::channel($user) === 'email') {
            Mail::to($user->email)->send(new OtpMail($code, (int) (self::TTL_SECONDS / 60)));

            return;
        }

        $this->outbox->queue($user, self::WA_TEMPLATE, [$code, (int) (self::TTL_SECONDS / 60)]);
    }

    private function key(User $user): string
    {
        return 'otp|'.$user->id;
    }

    private function hash(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->id.'|'.$code, (string) config('app.key'));
    }
}
