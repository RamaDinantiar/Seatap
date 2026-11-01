<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Nomor dokumen seperti INV-2611-000123 (prefix-tahunbulan-urutan). */
class DocumentNumber
{
    public static function next(string $prefix, string $table): string
    {
        $stem = $prefix.'-'.now()->format('ym').'-';
        $last = DB::table($table)->where('number', 'like', $stem.'%')->max('number');
        $sequence = $last ? ((int) substr($last, -6)) + 1 : 1;

        return $stem.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
