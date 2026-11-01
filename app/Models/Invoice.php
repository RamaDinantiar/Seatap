<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property InvoiceType $type
 * @property InvoiceStatus $status
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property Carbon $issue_date
 * @property Carbon $due_date
 * @property Carbon|null $payable_until
 * @property Carbon|null $paid_at
 * @property Carbon|null $cancelled_at
 * @property Carbon $pay_token_expires_at
 */
class Invoice extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'status' => InvoiceStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'issue_date' => 'date',
            'due_date' => 'date',
            'payable_until' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'pay_token_expires_at' => 'datetime',
        ];
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /** @return BelongsTo<User, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<Tenancy, $this> */
    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function isPayable(): bool
    {
        return in_array($this->status, [InvoiceStatus::BelumDibayar, InvoiceStatus::Pending, InvoiceStatus::Gagal], true);
    }

    /** Penanda tambahan, bukan status (PRD OWN-INV-03 KP2). */
    public function isOverdue(): bool
    {
        return $this->isPayable() && $this->due_date->lt(today());
    }

    /** @param  Builder<Invoice>  $query */
    public function scopeUnpaid(Builder $query): void
    {
        $query->whereIn('status', ['belum_dibayar', 'pending', 'gagal']);
    }

    /** @return BelongsTo<RentalApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(RentalApplication::class);
    }

    public function periodLabel(): string
    {
        return $this->period_start
            ? $this->period_start->translatedFormat('F Y')
            : ($this->items->first()->description ?? 'Tagihan tambahan');
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
