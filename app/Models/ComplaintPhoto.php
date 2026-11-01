<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * Foto keluhan di disk privat. Tidak pernah punya URL publik: dibuka lewat signed URL 10 menit
 * yang hanya diterbitkan untuk penghuni, pemilik properti, dan admin (TRD 11).
 *
 * @property string $id
 * @property string $complaint_id
 * @property string|null $complaint_update_id
 * @property string $path
 */
class ComplaintPhoto extends Model
{
    use HasUlids;

    protected $guarded = [];

    /** @return BelongsTo<Complaint, $this> */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function signedUrl(): string
    {
        return URL::temporarySignedRoute('complaint-photos.show', now()->addMinutes(10), ['photo' => $this->id]);
    }
}
