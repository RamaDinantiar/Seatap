<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum ApplicationStatus: string implements Labeled
{
    use HasLabel;

    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';
    case Kedaluwarsa = 'kedaluwarsa';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Menunggu pembayaran',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Selesai => 'Selesai',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Diajukan => 'info',
            self::Disetujui => 'warning',
            self::Ditolak => 'neutral',
            self::Dibatalkan => 'neutral',
            self::Kedaluwarsa => 'neutral',
            self::Selesai => 'success',
        };
    }
}
