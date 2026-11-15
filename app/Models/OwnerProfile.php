<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<mixed>|null $enabled_payment_methods
 * @property bool $whatsapp_contact_enabled
 * @property CarbonImmutable|null $kyc_updated_at
 * @property CarbonImmutable|null $onboarding_completed_at
 */
class OwnerProfile extends Model
{
    /** Perkiraan jumlah properti saat mendaftar. */
    public const PROPERTY_COUNTS = ['1' => '1 properti', '2-3' => '2–3 properti', '4-10' => '4–10 properti', '10+' => 'Lebih dari 10 properti'];

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'enabled_payment_methods' => 'array',
            'whatsapp_contact_enabled' => 'boolean',
            'kyc_updated_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
