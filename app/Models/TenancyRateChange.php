<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tarif baru penghunian yang berlaku mulai awal periode tertentu (Backend Schema: tenancy_rate_changes).
 *
 * @property Carbon $effective_from
 */
class TenancyRateChange extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['effective_from' => 'date'];
    }

    /** @return BelongsTo<Tenancy, $this> */
    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }
}
