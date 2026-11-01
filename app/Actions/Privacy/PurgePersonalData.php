<?php

namespace App\Actions\Privacy;

use App\Enums\AccountType;
use App\Enums\ComplaintStatus;
use App\Enums\TenancyStatus;
use App\Models\ComplaintPhoto;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Minimisasi data pribadi mingguan (TRD 8 `PurgePersonalData`, PRD OWN-TEN-02 KP6, UU PDP). Aman dijalankan ulang.
 *
 * Batas: 12 bulan setelah sewa terakhir berakhir.
 *
 * 1. Akun penghuni yang dibuat pemilik dan TIDAK PERNAH diaktifkan (status `diundang`), tanpa sewa yang masih
 *    berjalan: dianonimkan. Nama tetap (dibutuhkan riwayat & tagihan), nomor HP, email, kata sandi, dan profil
 *    pribadi dihapus. Akun yang sudah diaktifkan penghuni sendiri adalah milik penghuni, jadi tidak diubah;
 *    pemilik tetap tidak bisa melihat kontaknya (aturan di Tenancy::ownerCanSeePersonalData()).
 * 2. Foto keluhan dari keluhan yang selesai/dibatalkan > 12 bulan lalu dihapus dari penyimpanan.
 * 3. Log WhatsApp > 12 bulan: nomor tujuan dan isi pesan dikosongkan (baris tetap untuk statistik).
 */
class PurgePersonalData
{
    public const MONTHS = Tenancy::PERSONAL_DATA_MONTHS;

    /** @return array<string, int> */
    public function handle(): array
    {
        $cutoff = today()->subMonths(self::MONTHS);

        return [
            'akun_dianonimkan' => $this->anonymizeDormantInvitedTenants($cutoff),
            'foto_keluhan' => $this->deleteOldComplaintPhotos($cutoff),
            'log_whatsapp' => DB::table('notification_logs')->where('created_at', '<', $cutoff)->whereNotNull('destination')
                ->update(['destination' => null, 'params' => null, 'updated_at' => now()]),
        ];
    }

    private function anonymizeDormantInvitedTenants(\DateTimeInterface $cutoff): int
    {
        $count = 0;

        User::where('account_type', AccountType::Penyewa)->where('status', 'diundang')
            ->whereNull('personal_data_purged_at')
            ->whereHas('tenancies')
            ->whereDoesntHave('tenancies', fn ($q) => $q->whereIn('status', [TenancyStatus::Aktif, TenancyStatus::AkanDatang]))
            ->with('tenancies')
            ->each(function (User $user) use ($cutoff, &$count) {
                $lastEnd = $user->tenancies->map(fn (Tenancy $t) => $t->finishedOn())->filter()->max();

                if (! $lastEnd || $lastEnd->greaterThanOrEqualTo($cutoff)) {
                    return;
                }

                DB::transaction(function () use ($user) {
                    $user->tenantProfile()->update([
                        'birth_date' => null, 'institution' => null,
                        'emergency_contact_name' => null, 'emergency_contact_phone' => null, 'emergency_contact_relation' => null,
                    ]);
                    $user->invitations()->delete();
                    $user->forceFill([
                        'phone' => null,
                        'email' => null,
                        'password' => bcrypt(Str::random(40)),
                        'remember_token' => null,
                        'status' => 'dianonimkan',
                        'personal_data_purged_at' => now(),
                    ])->save();
                });

                $count++;
            });

        return $count;
    }

    private function deleteOldComplaintPhotos(\DateTimeInterface $cutoff): int
    {
        $disk = Storage::disk(config('filesystems.media_private'));
        $count = 0;

        ComplaintPhoto::whereHas('complaint', fn ($q) => $q
            ->where(fn ($q) => $q->where('status', ComplaintStatus::Selesai)->where('resolved_at', '<', $cutoff))
            ->orWhere(fn ($q) => $q->where('status', ComplaintStatus::Dibatalkan)->where('cancelled_at', '<', $cutoff)))
            ->each(function (ComplaintPhoto $photo) use ($disk, &$count) {
                $disk->delete($photo->path);
                $photo->delete();
                $count++;
            });

        return $count;
    }
}
