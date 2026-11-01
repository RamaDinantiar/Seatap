<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum InvoiceStatus: string implements Labeled
{
    use HasLabel;

    case BelumDibayar = 'belum_dibayar';
    case Pending = 'pending';
    case Lunas = 'lunas';
    case Gagal = 'gagal';
    case Kedaluwarsa = 'kedaluwarsa';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::BelumDibayar => 'Belum dibayar',
            self::Pending => 'Pending',
            self::Lunas => 'Lunas',
            self::Gagal => 'Gagal',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::BelumDibayar => 'neutral',
            self::Pending => 'warning',
            self::Lunas => 'success',
            self::Gagal => 'danger',
            self::Kedaluwarsa => 'neutral',
            self::Dibatalkan => 'neutral',
        };
    }
}
