<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum ComplaintStatus: string implements Labeled
{
    use HasLabel;

    case Menunggu = 'menunggu';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Diproses => 'info',
            self::Selesai => 'success',
            self::Dibatalkan => 'neutral',
        };
    }
}
