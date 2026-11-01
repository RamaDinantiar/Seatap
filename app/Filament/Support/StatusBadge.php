<?php

namespace App\Filament\Support;

use BackedEnum;

/** Warna lencana Filament dari `tone()` enum Seatap, agar status di panel admin sama dengan di aplikasi. */
class StatusBadge
{
    public static function label(mixed $state): string
    {
        return $state instanceof BackedEnum && method_exists($state, 'label') ? $state->label() : (string) $state;
    }

    public static function color(mixed $state): string
    {
        $tone = $state instanceof BackedEnum && method_exists($state, 'tone') ? $state->tone() : 'neutral';

        return match ($tone) {
            'success' => 'success',
            'warning' => 'warning',
            'danger' => 'danger',
            'info' => 'info',
            default => 'gray',
        };
    }
}
