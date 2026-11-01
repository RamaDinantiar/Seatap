<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum PaymentStatus: string implements Labeled
{
    use HasLabel;

    case Pending = 'pending';
    case Berhasil = 'berhasil';
    case Gagal = 'gagal';
    case Kedaluwarsa = 'kedaluwarsa';
    case PerluDitinjau = 'perlu_ditinjau';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Berhasil => 'Berhasil',
            self::Gagal => 'Gagal',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::PerluDitinjau => 'Perlu ditinjau',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Berhasil => 'success',
            self::Gagal => 'danger',
            self::Kedaluwarsa => 'neutral',
            self::PerluDitinjau => 'danger',
        };
    }
}
