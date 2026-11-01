<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum TenancyStatus: string implements Labeled
{
    use HasLabel;

    case AkanDatang = 'akan_datang';
    case Aktif = 'aktif';
    case Berakhir = 'berakhir';

    public function label(): string
    {
        return match ($this) {
            self::AkanDatang => 'Akan datang',
            self::Aktif => 'Aktif',
            self::Berakhir => 'Berakhir',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::AkanDatang => 'info',
            self::Aktif => 'dark',
            self::Berakhir => 'neutral',
        };
    }
}
