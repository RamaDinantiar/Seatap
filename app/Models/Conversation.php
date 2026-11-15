<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $last_message_at
 * @property Carbon|null $tenant_last_read_at
 * @property Carbon|null $owner_last_read_at
 */
class Conversation extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'tenant_last_read_at' => 'datetime',
            'owner_last_read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<User, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** @return HasOne<Message, $this> */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /** Pemilik memblokir penyewa ini: tidak ada pesan baru dari kedua arah. */
    public function isBlocked(): bool
    {
        return ChatBlock::between($this->owner_id, $this->tenant_id);
    }

    /** Pesan dari pihak lawan yang belum dibaca oleh `$user`. */
    public function unreadFor(User $user): int
    {
        $readAt = $user->id === $this->owner_id ? $this->owner_last_read_at : $this->tenant_last_read_at;

        return $this->messages()->where('sender_id', '!=', $user->id)
            ->when($readAt, fn ($q) => $q->where('created_at', '>', $readAt))->count();
    }

    public function markReadBy(User $user): void
    {
        $column = $user->id === $this->owner_id ? 'owner_last_read_at' : 'tenant_last_read_at';
        $this->forceFill([$column => now()])->saveQuietly();
    }
}
