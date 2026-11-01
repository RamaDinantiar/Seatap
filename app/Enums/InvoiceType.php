<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum InvoiceType: string implements Labeled
{
    use HasLabel;

    case Pertama = 'pertama';
    case Sewa = 'sewa';
    case Tambahan = 'tambahan';

    public function label(): string
    {
        return match ($this) {
            self::Pertama => 'Tagihan pertama',
            self::Sewa => 'Sewa',
            self::Tambahan => 'Tambahan',
        };
    }
}
