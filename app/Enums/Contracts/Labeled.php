<?php

namespace App\Enums\Contracts;

/** Enum yang punya label tampilan berbahasa Indonesia (dipakai Present::status untuk badge). */
interface Labeled
{
    public function label(): string;
}
