<?php

namespace App\Models;

use App\Enums\DepositStatus;
use App\Enums\TenancyStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property TenancyStatus $status
 * @property DepositStatus $deposit_status
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property Carbon $next_period_start
 * @property Carbon|null $ended_at
 */
class Tenancy extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => TenancyStatus::class,
            'deposit_status' => DepositStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'next_period_start' => 'date',
            'ended_at' => 'datetime',
        ];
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

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<TenancyRateChange, $this> */
    public function rateChanges(): HasMany
    {
        return $this->hasMany(TenancyRateChange::class);
    }

    /** Nominal per siklus yang berlaku untuk periode yang dimulai `$periodStart` (perubahan tarif terakhir yang sudah efektif). */
    public function cycleAmountFor(\DateTimeInterface $periodStart): int
    {
        $change = $this->rateChanges()->whereDate('effective_from', '<=', $periodStart)->orderByDesc('effective_from')->first();

        return $change ? $change->cycle_amount : $this->cycle_amount;
    }

    /** Data pribadi penghuni boleh dilihat pemilik selama penghunian + 12 bulan setelah berakhir (PRD OWN-TEN-02 KP6). */
    public const PERSONAL_DATA_MONTHS = 12;

    /** Tanggal sewa benar-benar selesai (tanggal berakhir yang tercatat, atau saat diakhiri). */
    public function finishedOn(): ?CarbonInterface
    {
        if ($this->status !== TenancyStatus::Berakhir) {
            return null;
        }

        return $this->end_date ?? $this->ended_at;
    }

    /**
     * Apakah pemilik masih boleh melihat kontak & profil penghuni dari penghunian ini.
     * Tetap boleh bila penghuni yang sama masih menyewa di properti pemilik ini (mis. setelah pindah kamar).
     */
    public function ownerCanSeePersonalData(): bool
    {
        $finished = $this->finishedOn();

        if (! $finished || $finished->greaterThanOrEqualTo(today()->subMonths(self::PERSONAL_DATA_MONTHS))) {
            return true;
        }

        return self::where('owner_id', $this->owner_id)->where('tenant_id', $this->tenant_id)
            ->whereIn('status', [TenancyStatus::Aktif, TenancyStatus::AkanDatang])->exists();
    }

    /** Tarif per bulan yang berlaku pada `$date`. Memakai relasi `rateChanges` bila sudah dimuat. */
    public function rentAmountOn(\DateTimeInterface $date): int
    {
        $changes = $this->relationLoaded('rateChanges') ? $this->rateChanges : $this->rateChanges()->get();
        $change = $changes->filter(fn ($c) => $c->effective_from->lte($date))->sortByDesc('effective_from')->first();

        return $change ? $change->rent_amount : $this->rent_amount;
    }

    /** Perubahan tarif terdekat yang belum berlaku. */
    public function upcomingRateChange(): ?TenancyRateChange
    {
        $changes = $this->relationLoaded('rateChanges') ? $this->rateChanges : $this->rateChanges()->get();

        return $changes->filter(fn ($c) => $c->effective_from->isAfter(today()))->sortBy('effective_from')->first();
    }

    /** @return BelongsTo<Tenancy, $this> */
    public function previous(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class, 'previous_tenancy_id');
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** @return HasMany<Complaint, $this> */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}
