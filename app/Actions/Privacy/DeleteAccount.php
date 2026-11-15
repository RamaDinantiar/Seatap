<?php

namespace App\Actions\Privacy;

use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PropertyStatus;
use App\Enums\TenancyStatus;
use App\Models\ChatBlock;
use App\Models\Conversation;
use App\Models\Invoice;
use App\Models\MessageReport;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hapus akun atas permintaan pengguna (UU PDP Pasal 8: hak mengakhiri pemrosesan dan menghapus data pribadi).
 *
 * Identitas dihapus (nama diganti, email/HP/kata sandi/profil dikosongkan) sehingga akun tidak bisa dipakai lagi.
 * Baris tagihan, pembayaran, dan riwayat sewa tetap ada tanpa identitas karena kewajiban pencatatan keuangan
 * dan karena riwayat itu juga milik pihak lain (pemilik kos / penghuni).
 */
class DeleteAccount
{
    public const DELETED_NAME = 'Pengguna terhapus';

    /**
     * Alasan akun belum bisa dihapus; kosong = boleh.
     *
     * @return list<string>
     */
    public function blockers(User $user): array
    {
        $blockers = [];

        if ($user->account_type === AccountType::Admin) {
            return ['Akun admin dihapus lewat pengelola sistem.'];
        }

        if ($user->account_type === AccountType::Penyewa) {
            if (Tenancy::where('tenant_id', $user->id)->whereIn('status', [TenancyStatus::Aktif, TenancyStatus::AkanDatang])->exists()) {
                $blockers[] = 'Anda masih memiliki sewa yang berjalan. Akhiri sewa bersama pemilik kos terlebih dahulu.';
            }
            if (Invoice::where('tenant_id', $user->id)->whereIn('status', [InvoiceStatus::BelumDibayar, InvoiceStatus::Pending])->exists()) {
                $blockers[] = 'Masih ada tagihan yang belum lunas.';
            }
            if (RentalApplication::where('applicant_id', $user->id)->where('status', ApplicationStatus::Disetujui)->exists()) {
                $blockers[] = 'Ada pengajuan sewa yang sudah disetujui dan menunggu pembayaran. Bayar atau batalkan terlebih dahulu.';
            }
        }

        if ($user->account_type === AccountType::Pemilik) {
            if (Property::where('owner_id', $user->id)->whereIn('status', [PropertyStatus::Aktif, PropertyStatus::MenungguVerifikasi])->exists()) {
                $blockers[] = 'Masih ada properti yang tayang atau menunggu verifikasi. Nonaktifkan properti Anda terlebih dahulu.';
            }
            if (Tenancy::where('owner_id', $user->id)->whereIn('status', [TenancyStatus::Aktif, TenancyStatus::AkanDatang])->exists()) {
                $blockers[] = 'Masih ada penghuni aktif di properti Anda.';
            }
            if (Invoice::where('owner_id', $user->id)->whereIn('status', [InvoiceStatus::BelumDibayar, InvoiceStatus::Pending])->exists()) {
                $blockers[] = 'Masih ada tagihan penghuni yang belum selesai.';
            }
        }

        return $blockers;
    }

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Pengajuan yang masih menunggu tanggapan dibatalkan agar pemilik tidak menanggapi akun yang sudah tiada.
            RentalApplication::where('applicant_id', $user->id)->where('status', ApplicationStatus::Diajukan)
                ->update(['status' => ApplicationStatus::Dibatalkan, 'updated_at' => now()]);

            $user->tenantProfile()->update([
                'gender' => null, 'birth_date' => null, 'occupation' => null, 'institution' => null,
                'emergency_contact_name' => null, 'emergency_contact_phone' => null, 'emergency_contact_relation' => null,
                'preferences' => null,
            ]);
            $user->ownerProfile()->update(['business_name' => null, 'city' => null, 'expected_properties' => null, 'whatsapp_contact_phone' => null, 'whatsapp_contact_enabled' => false]);
            $user->favorites()->detach();
            // Isi chat adalah data pribadi: percakapan yang melibatkan akun ini dihapus (pesan ikut terhapus).
            Conversation::where('tenant_id', $user->id)->orWhere('owner_id', $user->id)->delete();
            ChatBlock::where('owner_id', $user->id)->orWhere('blocked_user_id', $user->id)->delete();
            // Laporan tetap tercatat untuk penanganan penyalahgunaan, tetapi isi pesan dan catatannya dibersihkan.
            MessageReport::where('reporter_id', $user->id)->orWhere('reported_user_id', $user->id)->update(['context' => null, 'note' => null]);
            $user->notifications()->delete();
            $user->invitations()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('notification_logs')->where('user_id', $user->id)->update(['destination' => null, 'params' => null]);

            $user->forceFill([
                'name' => self::DELETED_NAME,
                'email' => null,
                'phone' => null,
                'google_id' => null,
                'password' => bcrypt(Str::random(40)),
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'status' => 'dihapus',
                'personal_data_purged_at' => now(),
            ])->save();
        });
    }
}
