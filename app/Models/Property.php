<?php

namespace App\Models;

use App\Enums\PropertyGender;
use App\Enums\PropertyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property PropertyGender $gender_type
 * @property PropertyStatus $status
 * @property array<mixed> $allowed_billing_cycles
 * @property bool $is_exclusive
 * @property bool $reminders_enabled
 * @property Carbon|null $verified_at
 * @property Carbon|null $published_at
 * @property Carbon|null $submitted_at
 * @property float $lat
 * @property float $lng
 * @property float $public_lat
 * @property float $public_lng
 */
class Property extends Model
{
    use HasUlids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'gender_type' => PropertyGender::class,
            'status' => PropertyStatus::class,
            'allowed_billing_cycles' => 'array',
            'is_exclusive' => 'boolean',
            'reminders_enabled' => 'boolean',
            'verified_at' => 'datetime',
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'public_lat' => 'float',
            'public_lng' => 'float',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<PropertyPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(PropertyPhoto::class)->orderBy('sort_order');
    }

    /** @return BelongsToMany<Facility, $this> */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class)->orderBy('sort_order');
    }

    /** @return HasMany<RoomType, $this> */
    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class)->orderBy('sort_order');
    }

    /** @return HasMany<Room, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /** @return HasMany<Tenancy, $this> */
    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    /**
     * Properti aktif yang tampil di pencarian publik.
     *
     * @param  Builder<Property>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PropertyStatus::Aktif);
    }

    /**
     * Hanya properti dengan minimal satu kamar tersedia (PRD PUB-01 KP5).
     *
     * @param  Builder<Property>  $query
     */
    public function scopeHasAvailability(Builder $query): void
    {
        $query->whereHas('roomTypes', fn (Builder $q) => $q->where('available_count', '>', 0));
    }

    public function coverUrl(): ?string
    {
        return $this->photos->first()?->url();
    }

    /** Area publik: nama jalan/kelurahan tanpa alamat lengkap (TRD 6.2). */
    public function publicArea(): string
    {
        return collect([$this->street_name, $this->district, $this->city])->filter()->unique()->implode(', ');
    }
}
