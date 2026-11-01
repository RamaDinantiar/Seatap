<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum DepositStatus: string implements Labeled
{
    use HasLabel;

    case TidakAda = 'tidak_ada';
    case BelumDibayar = 'belum_dibayar';
    case Dibayar = 'dibayar';
    case Dikembalikan = 'dikembalikan';
    case Dipotong = 'dipotong';
    case Ditahan = 'ditahan';

    public function label(): string
    {
        return match ($this) {
            self::TidakAda => 'Tidak ada',
            self::BelumDibayar => 'Belum dibayar',
            self::Dibayar => 'Sudah dibayar',
            self::Dikembalikan => 'Dikembalikan',
            self::Dipotong => 'Dipotong',
            self::Ditahan => 'Ditahan',
        };
    }
}
