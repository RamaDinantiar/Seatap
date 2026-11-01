<?php

namespace App\Enums;

use App\Enums\Contracts\Labeled;

enum PropertyGender: string implements Labeled
{
    use HasLabel;

    case Putra = 'putra';
    case Putri = 'putri';
    case Campur = 'campur';

    public function label(): string
    {
        return match ($this) {
            self::Putra => 'Putra',
            self::Putri => 'Putri',
            self::Campur => 'Campur',
        };
    }
}
