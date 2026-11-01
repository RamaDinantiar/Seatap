<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum ExpenseCategory: string implements Labeled
{
    use HasLabel;

    case Listrik = 'listrik';
    case Air = 'air';
    case Internet = 'internet';
    case Maintenance = 'maintenance';
    case Kebersihan = 'kebersihan';
    case Keamanan = 'keamanan';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Listrik => 'Listrik',
            self::Air => 'Air',
            self::Internet => 'Internet',
            self::Maintenance => 'Maintenance',
            self::Kebersihan => 'Kebersihan',
            self::Keamanan => 'Keamanan',
            self::Lainnya => 'Lainnya',
        };
    }
}
