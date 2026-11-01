<?php

namespace App\Actions\Property;

use App\Actions\Payments\OwnerPaymentAccount;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Siklus verifikasi properti (PRD OWN-PROP-01 KP2–KP3, ADM-01, App Flow 6.5):
 * Draf/Ditolak → Menunggu verifikasi → Aktif/Ditolak; Aktif ↔ Nonaktif (ditangguhkan admin).
 * Hanya properti Aktif yang tampil di pencarian publik.
 */
class PropertyVerification
{
    public const MIN_PHOTOS = 3;

    /**
     * Syarat yang belum terpenuhi sebelum properti boleh diajukan; kosong = siap diajukan.
     *
     * @return list<string>
     */
    public static function missingRequirements(Property $property): array
    {
        $property->loadMissing(['photos', 'roomTypes.rooms', 'owner.ownerProfile']);
        $missing = [];

        foreach (['name' => 'nama kos', 'address_line' => 'alamat lengkap', 'district' => 'kecamatan', 'city' => 'kota', 'description' => 'deskripsi'] as $column => $label) {
            if (blank($property->getAttribute($column))) {
                $missing[] = "Isi {$label}.";
            }
        }

        if ($property->roomTypes->isEmpty()) {
            $missing[] = 'Tambahkan minimal satu tipe kamar.';
        }

        if ($property->roomTypes->flatMap->rooms->isEmpty()) {
            $missing[] = 'Tambahkan minimal satu kamar.';
        }

        if ($property->photos->count() < self::MIN_PHOTOS) {
            $missing[] = sprintf('Unggah minimal %d foto (sekarang %d).', self::MIN_PHOTOS, $property->photos->count());
        }

        // KP3: sub-akun pembayaran harus aktif. Baru ditegakkan setelah xenPlatform tersambung (XENDIT_PLATFORM=true),
        // supaya pemilik tetap bisa tayang dan memakai lunas manual selama pembayaran online belum tersedia.
        if (OwnerPaymentAccount::mode() === 'xenplatform' && $property->owner->ownerProfile?->kyc_status !== 'aktif') {
            $missing[] = 'Aktifkan akun pembayaran online terlebih dahulu.';
        }

        return $missing;
    }

    /** Pemilik mengajukan properti untuk ditinjau admin. */
    public function submit(Property $property): void
    {
        if (! in_array($property->status, [PropertyStatus::Draf, PropertyStatus::Ditolak], true)) {
            throw ValidationException::withMessages(['status' => 'Properti ini tidak sedang berstatus Draf atau Ditolak.']);
        }

        if ($missing = self::missingRequirements($property)) {
            throw ValidationException::withMessages(['status' => $missing]);
        }

        $property->update(['status' => PropertyStatus::MenungguVerifikasi, 'submitted_at' => now(), 'rejection_reason' => null]);
    }

    public function approve(Property $property, User $admin): void
    {
        $this->expect($property, [PropertyStatus::MenungguVerifikasi]);

        $property->update([
            'status' => PropertyStatus::Aktif,
            'verified_at' => now(),
            'published_at' => $property->published_at ?? now(),
            'rejection_reason' => null,
        ]);
    }

    public function reject(Property $property, User $admin, string $reason): void
    {
        $this->expect($property, [PropertyStatus::MenungguVerifikasi]);

        $property->update(['status' => PropertyStatus::Ditolak, 'rejection_reason' => $reason]);
    }

    /** Admin menangguhkan properti aktif (mis. laporan iklan palsu); tidak tampil di pencarian. */
    public function suspend(Property $property, User $admin, string $reason): void
    {
        $this->expect($property, [PropertyStatus::Aktif]);

        $property->update(['status' => PropertyStatus::Nonaktif, 'rejection_reason' => $reason]);
    }

    public function reactivate(Property $property, User $admin): void
    {
        $this->expect($property, [PropertyStatus::Nonaktif]);

        $property->update(['status' => PropertyStatus::Aktif, 'rejection_reason' => null]);
    }

    /** @param  list<PropertyStatus>  $allowed */
    private function expect(Property $property, array $allowed): void
    {
        if (! in_array($property->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => "Status properti sekarang {$property->status->label()}; tindakan ini tidak berlaku."]);
        }
    }
}
