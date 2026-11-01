<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum PropertyStatus: string implements Labeled
{
    use HasLabel;

    case Draf = 'draf';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Aktif = 'aktif';
    case Ditolak = 'ditolak';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::MenungguVerifikasi => 'Menunggu verifikasi',
            self::Aktif => 'Aktif',
            self::Ditolak => 'Ditolak',
            self::Nonaktif => 'Nonaktif',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draf => 'neutral',
            self::MenungguVerifikasi => 'warning',
            self::Aktif => 'success',
            self::Ditolak => 'danger',
            self::Nonaktif => 'neutral',
        };
    }
}
