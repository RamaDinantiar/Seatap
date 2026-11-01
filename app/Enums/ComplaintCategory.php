<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum ComplaintCategory: string implements Labeled
{
    use HasLabel;

    case Listrik = 'listrik';
    case Air = 'air';
    case Ac = 'ac';
    case Internet = 'internet';
    case Furnitur = 'furnitur';
    case KamarMandi = 'kamar_mandi';
    case Kebersihan = 'kebersihan';
    case Keamanan = 'keamanan';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Listrik => 'Listrik',
            self::Air => 'Air',
            self::Ac => 'AC',
            self::Internet => 'Internet',
            self::Furnitur => 'Furnitur',
            self::KamarMandi => 'Kamar mandi',
            self::Kebersihan => 'Kebersihan',
            self::Keamanan => 'Keamanan',
            self::Lainnya => 'Lainnya',
        };
    }
}
