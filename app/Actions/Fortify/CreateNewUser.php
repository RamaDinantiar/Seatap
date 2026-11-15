<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Enums\AccountType;
use App\Http\Controllers\Auth\VerificationController;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Daftar sebagai Pencari Kos atau Pemilik Kos (PRD AUTH-01).
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'account_type' => ['required', Rule::in([AccountType::Penyewa->value, AccountType::Pemilik->value])],
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:255'],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Centang persetujuan Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.',
        ], [
            'name' => 'nama lengkap',
            'contact' => 'email atau nomor WhatsApp',
            'password' => 'kata sandi',
        ])->validate();

        $contact = trim($input['contact']);
        $email = null;
        $phone = null;

        if (Phone::looksLikePhone($contact)) {
            $phone = Phone::normalize($contact);

            if (! $phone) {
                throw ValidationException::withMessages(['contact' => 'Nomor WhatsApp belum valid. Gunakan format 08xxxxxxxxxx.']);
            }
        } else {
            $email = Str::lower($contact);
            Validator::make(['contact' => $email], ['contact' => ['email']], [
                'contact.email' => 'Email belum valid. Contoh: nama@email.com.',
            ])->validate();
        }

        $sameContact = fn () => User::where(fn ($q) => $q->when($email, fn ($q) => $q->where('email', $email))->when($phone, fn ($q) => $q->where('phone', $phone)));

        // Akun yang tidak pernah diverifikasi tidak boleh mengunci email/nomor milik orang lain: pendaftaran baru menggantikannya.
        $sameContact()->where('status', VerificationController::PENDING)->get()->each->forceDelete();

        // Pesan tidak membocorkan apakah akun sudah ada (PRD AUTH-01 KP5).
        if ($sameContact()->exists()) {
            throw ValidationException::withMessages(['contact' => 'Data ini tidak dapat dipakai untuk mendaftar. Silakan masuk atau gunakan data lain.']);
        }

        return DB::transaction(function () use ($input, $email, $phone) {
            $user = User::create([
                'account_type' => $input['account_type'],
                'status' => VerificationController::PENDING,
                'name' => $input['name'],
                'email' => $email,
                'phone' => $phone,
                'password' => $input['password'],
            ]);
            $user->recordConsent();

            $user->account_type === AccountType::Pemilik
                ? $user->ownerProfile()->create()
                : $user->tenantProfile()->create();

            return $user;
        });
    }
}
