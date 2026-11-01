<?php

namespace App\Actions\Tenancy;

use App\Actions\Billing\GenerateTenancyInvoices;
use App\Enums\AccountType;
use App\Enums\DepositStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use App\Support\BillingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pemilik menambahkan penghuni lama secara manual (PRD OWN-TEN-01, App Flow 2.3).
 *
 * Nomor WhatsApp milik akun penyewa yang sudah ada → penghunian ditautkan ke akun itu.
 * Nomor baru → akun berstatus `diundang` dibuat dan undangan diterbitkan.
 * Tidak ada tagihan mundur: tagihan pertama lewat Seatap adalah periode yang dipilih pemilik.
 */
class AddManualTenant
{
    public function __construct(private SendInvitation $sendInvitation, private GenerateTenancyInvoices $generateInvoices) {}

    /**
     * @param  array<string, mixed>  $data  input tervalidasi dari form tambah penghuni; `phone` sudah dinormalisasi ke E.164
     * @return array{tenancy: Tenancy, invite_url: ?string}
     */
    public function handle(User $owner, array $data): array
    {
        $start = CarbonImmutable::parse($data['start_date']);
        $cycle = (int) $data['billing_cycle_months'];
        $firstPeriod = CarbonImmutable::parse($data['first_period_start']);

        if (! collect(self::firstPeriodOptions($start, $cycle))->contains(fn ($d) => $d->equalTo($firstPeriod))) {
            throw ValidationException::withMessages(['first_period_start' => 'Pilih periode tagihan pertama dari daftar.']);
        }

        if ($data['end_date'] && $firstPeriod->gt($data['end_date'])) {
            throw ValidationException::withMessages(['first_period_start' => 'Periode tagihan pertama melewati tanggal berakhir sewa.']);
        }

        $result = DB::transaction(function () use ($owner, $data, $start, $cycle, $firstPeriod) {
            $room = Room::query()->with('property')->lockForUpdate()->findOrFail((string) $data['room_id']);

            if ($room->property->owner_id !== $owner->id) {
                abort(404);
            }

            if ($room->status !== RoomStatus::Tersedia) {
                throw ValidationException::withMessages(['room_id' => 'Kamar ini sudah tidak tersedia. Silakan pilih kamar lain.']);
            }

            [$tenant, $isNew] = $this->resolveTenant($data);

            $tenancy = Tenancy::create([
                'owner_id' => $owner->id,
                'property_id' => $room->property_id,
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'source' => 'manual',
                'start_date' => $start,
                'end_date' => $data['end_date'] ?: null,
                'status' => $start->isFuture() ? TenancyStatus::AkanDatang : TenancyStatus::Aktif,
                'rent_amount' => $data['rent_amount'],
                'billing_cycle_months' => $cycle,
                'cycle_amount' => $data['rent_amount'] * $cycle,
                'billing_day' => $start->day,
                'next_period_start' => $firstPeriod,
                'deposit_amount' => $data['deposit_amount'],
                'deposit_status' => $data['deposit_amount'] > 0 ? DepositStatus::from($data['deposit_status']) : DepositStatus::TidakAda,
            ]);

            $room->update(['status' => RoomStatus::Terisi]);
            $tenancy->setRelation('tenant', $tenant);

            return ['tenancy' => $tenancy, 'invite_url' => $isNew ? $this->sendInvitation->handle($tenancy, $owner) : null];
        });

        // Tagihan periode yang dimulai ≤ 7 hari lagi langsung terbit, sama seperti job harian.
        $this->generateInvoices->forTenancy($result['tenancy']->id, today()->addDays(7));

        return $result;
    }

    /**
     * Pilihan periode tagihan pertama: periode berjalan (atau periode pertama bila sewa belum mulai) dan dua periode sesudahnya.
     *
     * @return list<CarbonImmutable>
     */
    public static function firstPeriodOptions(CarbonImmutable $start, int $cycleMonths): array
    {
        $current = BillingCalendar::periodContaining($start, $start->day, $cycleMonths, today());

        return BillingCalendar::starts($current, $start->day, $cycleMonths, 3);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: User, 1: bool} akun penghuni dan apakah akun itu baru dibuat
     */
    private function resolveTenant(array $data): array
    {
        $existing = User::where('phone', $data['phone'])->first();

        if ($existing && $existing->account_type !== AccountType::Penyewa) {
            throw ValidationException::withMessages(['phone' => 'Nomor ini terdaftar sebagai akun pemilik kos dan tidak bisa dipakai untuk penghuni.']);
        }

        if ($data['email'] && User::where('email', $data['email'])->when($existing, fn ($q) => $q->whereKeyNot($existing->id))->exists()) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah dipakai akun lain. Kosongkan atau gunakan email lain.']);
        }

        $profile = collect($data)->only(['gender', 'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation'])->filter()->all();

        if ($existing) {
            // Data yang sudah diisi penghuni sendiri tidak ditimpa; hanya kolom kosong yang dilengkapi.
            $current = $existing->tenantProfile()->firstOrCreate([]);
            $current->update(collect($profile)->filter(fn ($v, $k) => blank($current->getAttribute($k)))->all());

            if ($data['email'] && ! $existing->email) {
                $existing->update(['email' => $data['email']]);
            }

            return [$existing, false];
        }

        $user = User::create([
            'account_type' => AccountType::Penyewa,
            'status' => 'diundang',
            'name' => $data['name'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'],
        ]);
        $user->tenantProfile()->create($profile);

        return [$user, true];
    }
}
