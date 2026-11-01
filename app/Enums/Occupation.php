<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum Occupation: string implements Labeled
{
    use HasLabel;

    case Mahasiswa = 'mahasiswa';
    case Pekerja = 'pekerja';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::Pekerja => 'Pekerja',
            self::Lainnya => 'Lainnya',
        };
    }
}
