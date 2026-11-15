<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** Pemilik kos menolak pesan baru dari satu penyewa. Tidak memengaruhi pengajuan sewa. */
class ChatBlock extends Model
{
    use HasUlids;

    protected $guarded = [];

    public static function between(string $ownerId, string $userId): bool
    {
        return static::where('owner_id', $ownerId)->where('blocked_user_id', $userId)->exists();
    }
}
