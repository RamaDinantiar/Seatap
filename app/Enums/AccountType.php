<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum AccountType: string implements Labeled
{
    use HasLabel;

    case Penyewa = 'penyewa';
    case Pemilik = 'pemilik';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Penyewa => 'Penyewa',
            self::Pemilik => 'Pemilik Kos',
            self::Admin => 'Admin',
        };
    }
}
