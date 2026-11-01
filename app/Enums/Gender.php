<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum Gender: string implements Labeled
{
    use HasLabel;

    case LakiLaki = 'laki_laki';
    case Perempuan = 'perempuan';

    public function label(): string
    {
        return match ($this) {
            self::LakiLaki => 'Laki-laki',
            self::Perempuan => 'Perempuan',
        };
    }
}
