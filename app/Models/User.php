<?php

namespace App\Models;

use App\Enums\AccountType;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property AccountType $account_type
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $phone_verified_at
 * @property Carbon|null $last_login_at
 * @property Carbon|null $terms_accepted_at
 * @property string|null $terms_version
 * @property string|null $privacy_version
 * @property Carbon|null $personal_data_purged_at
 * @property string|null $two_factor_secret
 * @property array<string>|null $two_factor_recovery_codes
 */
#[Fillable(['account_type', 'status', 'name', 'email', 'phone', 'password', 'email_verified_at', 'phone_verified_at'])]
#[Hidden(['password', 'remember_token', 'google_id', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUlids, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'terms_accepted_at' => 'datetime',
            'personal_data_purged_at' => 'datetime',
            'account_type' => AccountType::class,
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    /** Panel `/admin` hanya untuk akun admin yang tidak diblokir (TRD 5.2). */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->account_type === AccountType::Admin && $this->status !== 'diblokir';
    }

    public function isBlocked(): bool
    {
        return $this->status === 'diblokir';
    }

    // 2FA TOTP wajib untuk Admin Platform (TRD 5.3), dikelola Filament.
    public function getAppAuthenticationSecret(): ?string
    {
        return $this->two_factor_secret;
    }

    public function saveAppAuthenticationSecret(#[\SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['two_factor_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return (string) $this->email;
    }

    /** @return array<string>|null */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->two_factor_recovery_codes;
    }

    /** @param  array<string>|null  $codes */
    public function saveAppAuthenticationRecoveryCodes(#[\SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['two_factor_recovery_codes' => $codes])->save();
    }

    public function isOwner(): bool
    {
        return $this->account_type === AccountType::Pemilik;
    }

    public function isTenant(): bool
    {
        return $this->account_type === AccountType::Penyewa;
    }

    public function homeRoute(): string
    {
        return match ($this->account_type) {
            AccountType::Pemilik => route('owner.dashboard'),
            AccountType::Admin => url('/admin'),
            default => route('tenant.home'),
        };
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    /** @return HasOne<OwnerProfile, $this> */
    public function ownerProfile(): HasOne
    {
        return $this->hasOne(OwnerProfile::class);
    }

    /** @return HasOne<TenantProfile, $this> */
    public function tenantProfile(): HasOne
    {
        return $this->hasOne(TenantProfile::class);
    }

    /** @return HasMany<Property, $this> */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    /** @return HasMany<Tenancy, $this> */
    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class, 'tenant_id');
    }

    /** @return BelongsToMany<Property, $this> */
    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'favorites')->withPivot('created_at');
    }

    public function currentTenancy(): ?Tenancy
    {
        return $this->tenancies()
            ->whereIn('status', ['aktif', 'akan_datang'])
            ->with(['room.roomType', 'property'])
            ->orderBy('start_date')
            ->first();
    }

    /**
     * Undangan aktivasi akun untuk penghuni ini.
     *
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** Catat persetujuan atas versi Syarat & Ketentuan dan Kebijakan Privasi yang berlaku saat ini (UU PDP Pasal 22). */
    public function recordConsent(): void
    {
        $this->forceFill([
            'terms_accepted_at' => now(),
            'terms_version' => config('seatap.legal.terms_version'),
            'privacy_version' => config('seatap.legal.privacy_version'),
        ])->save();
    }
}
