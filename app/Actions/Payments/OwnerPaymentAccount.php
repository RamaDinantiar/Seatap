<?php

namespace App\Actions\Payments;

use App\Models\OwnerProfile;
use App\Models\User;
use App\Payments\Xendit\XenditClient;
use App\Payments\Xendit\XenditException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Onboarding sub-akun xenPlatform pemilik (PRD PAY-03, TRD 7.2).
 *
 * Mode:
 * - "xenplatform": XENDIT_PLATFORM=true. Sub-akun MANAGED dibuat; Xendit mengirim email undangan ke pemilik untuk
 *   verifikasi data diri dan rekening. Status diperbarui lewat webhook akun dan pengecekan tiap jam.
 * - "simulasi": selain itu (lokal / Test Mode tanpa xenPlatform). Akun langsung dianggap aktif agar alur bisa dicoba.
 *   Di produksi mode ini ditolak.
 */
class OwnerPaymentAccount
{
    /** Status sub-akun Xendit → status Seatap (owner_profiles.kyc_status). */
    private const STATUS = [
        'INVITED' => 'menunggu_verifikasi',
        'REGISTERED' => 'menunggu_verifikasi',
        'AWAITING_DOCS' => 'menunggu_verifikasi',
        'LIVE' => 'aktif',
        'SUSPENDED' => 'ditangguhkan',
    ];

    public function __construct(private XenditClient $client) {}

    public static function mode(): string
    {
        return config('services.xendit.secret_key') && config('services.xendit.platform') ? 'xenplatform' : 'simulasi';
    }

    public function activate(User $owner): OwnerProfile
    {
        $profile = $owner->ownerProfile()->firstOrCreate();

        if ($profile->xendit_sub_account_id) {
            return $this->sync($profile);
        }

        if (self::mode() === 'simulasi') {
            if (app()->isProduction()) {
                throw ValidationException::withMessages(['account' => 'Pembayaran online belum tersedia. Hubungi Seatap.']);
            }

            $profile->update(['xendit_sub_account_id' => 'sim_'.$owner->id, 'kyc_status' => 'aktif', 'kyc_updated_at' => now()]);

            return $profile;
        }

        if (! $owner->email) {
            throw ValidationException::withMessages(['account' => 'Tambahkan email di Pengaturan akun terlebih dahulu. Xendit mengirim undangan verifikasi ke email.']);
        }

        try {
            $account = $this->client->createAccount($owner->email, $profile->business_name ?: $owner->name, (string) config('services.xendit.account_type', 'MANAGED'));
        } catch (XenditException $e) {
            Log::error('Gagal membuat sub-akun Xendit', ['owner_id' => $owner->id, 'status' => $e->getCode(), 'error_code' => $e->errorCode, 'message' => $e->getMessage()]);

            throw ValidationException::withMessages(['account' => $e->errorCode === 'DUPLICATE_ERROR'
                ? 'Email ini sudah terdaftar di Xendit. Hubungi Seatap untuk menghubungkan akun Anda.'
                : 'Xendit sedang tidak dapat dihubungi. Coba lagi beberapa saat lagi.']);
        }

        $this->apply($profile, (string) $account['id'], (string) ($account['status'] ?? 'INVITED'));

        return $profile;
    }

    /** Ambil status terbaru sub-akun dari Xendit. Aman dipanggil berulang. */
    public function sync(OwnerProfile $profile): OwnerProfile
    {
        $id = $profile->xendit_sub_account_id;

        if (! $id || str_starts_with($id, 'sim_') || self::mode() !== 'xenplatform') {
            return $profile;
        }

        $account = $this->client->getAccount($id);
        $this->apply($profile, $id, (string) ($account['status'] ?? ''));

        return $profile;
    }

    /** Dipakai job terjadwal: semua sub-akun yang belum aktif. @return int jumlah yang berubah status */
    public function syncPending(): int
    {
        if (self::mode() !== 'xenplatform') {
            return 0;
        }

        $changed = 0;

        OwnerProfile::query()
            ->whereNotNull('xendit_sub_account_id')
            ->where('kyc_status', '!=', 'aktif')
            ->each(function (OwnerProfile $profile) use (&$changed) {
                $before = $profile->kyc_status;

                try {
                    $changed += (int) ($this->sync($profile)->kyc_status !== $before);
                } catch (XenditException $e) {
                    Log::warning('Gagal sinkron sub-akun Xendit', ['user_id' => $profile->user_id, 'message' => $e->getMessage()]);
                }
            });

        return $changed;
    }

    private function apply(OwnerProfile $profile, string $accountId, string $remoteStatus): void
    {
        $status = self::STATUS[strtoupper($remoteStatus)] ?? $profile->kyc_status;

        $profile->fill(['xendit_sub_account_id' => $accountId, 'kyc_status' => $status]);

        if ($profile->isDirty()) {
            $profile->kyc_updated_at = now();
            $profile->save();
        }
    }
}
