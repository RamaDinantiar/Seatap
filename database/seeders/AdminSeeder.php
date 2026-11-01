<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun Admin Platform awal (Backend Schema: AdminSeeder). Kredensial dari ADMIN_EMAIL / ADMIN_PASSWORD (config/auth.php);
 * di luar produksi jatuh ke admin@seatap.test / password1. 2FA disiapkan saat admin pertama kali masuk ke /admin.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('auth.admin.email') ?: (app()->isProduction() ? null : 'admin@seatap.test');
        $password = config('auth.admin.password') ?: (app()->isProduction() ? null : 'password1');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD belum diisi; akun admin tidak dibuat.');

            return;
        }

        User::firstOrCreate(['email' => $email], [
            'account_type' => AccountType::Admin,
            'status' => 'aktif',
            'name' => 'Admin Seatap',
            'password' => $password,
            'email_verified_at' => now(),
        ]);
    }
}
