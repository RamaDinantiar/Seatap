<?php

namespace App\Enums;

trait HasLabel
{
    /**
     * Pilihan untuk dropdown/segmented control di frontend.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
