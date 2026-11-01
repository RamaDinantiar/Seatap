<?php

namespace App\Support;

/** Normalisasi nomor WhatsApp Indonesia ke format E.164 (+628...). */
class Phone
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^628\d{7,12}$/', $digits) ? '+'.$digits : null;
    }

    public static function looksLikePhone(string $value): bool
    {
        return ! str_contains($value, '@') && preg_match('/^[\d\s+\-()]+$/', $value) === 1;
    }

    /** Tampilan tersamar: 0812-xxxx-6789. */
    public static function mask(?string $e164): string
    {
        if (! $e164) {
            return '';
        }

        $local = '0'.substr($e164, 3);

        return substr($local, 0, 4).'-xxxx-'.substr($local, -4);
    }
}
