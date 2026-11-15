<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\Occupation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Gender|null $gender
 * @property Occupation|null $occupation
 * @property array<string, mixed>|null $preferences
 * @property Carbon|null $onboarding_completed_at
 */
class TenantProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'occupation' => Occupation::class,
            'birth_date' => 'encrypted',
            'emergency_contact_name' => 'encrypted',
            'emergency_contact_phone' => 'encrypted',
            'preferences' => 'array',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isComplete(): bool
    {
        return $this->gender && $this->occupation && $this->emergency_contact_name && $this->emergency_contact_phone;
    }
}
