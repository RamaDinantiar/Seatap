<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property array<int, array{from: string, body: string, at: string}>|null $context
 * @property Carbon|null $handled_at
 */
class MessageReport extends Model
{
    use HasUlids;

    /** @var array<string, string> */
    public const REASONS = [
        'spam' => 'Spam atau promosi',
        'kasar' => 'Kata kasar atau pelecehan',
        'penipuan' => 'Penipuan atau permintaan uang',
        'lainnya' => 'Lainnya',
    ];

    public const STATUSES = ['baru' => 'Baru', 'ditinjau' => 'Ditinjau', 'selesai' => 'Selesai'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['context' => 'array', 'handled_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
