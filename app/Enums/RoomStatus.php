<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum RoomStatus: string implements Labeled
{
    use HasLabel;

    case Tersedia = 'tersedia';
    case Dipesan = 'dipesan';
    case Terisi = 'terisi';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Dipesan => 'Dipesan',
            self::Terisi => 'Terisi',
            self::Maintenance => 'Maintenance',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Tersedia => 'success',
            self::Dipesan => 'info',
            self::Terisi => 'dark',
            self::Maintenance => 'warning',
        };
    }
}
