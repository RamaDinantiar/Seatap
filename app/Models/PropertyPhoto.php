<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PropertyPhoto extends Model
{
    use HasUlids;

    protected $guarded = [];

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** Foto demo memakai path `/images/...`; foto unggahan disimpan di disk media (lokal `public` atau Cloudflare R2). */
    public function url(): string
    {
        return str_starts_with($this->path, 'http') || str_starts_with($this->path, '/')
            ? $this->path
            : Storage::disk(config('filesystems.media'))->url($this->path);
    }
}
