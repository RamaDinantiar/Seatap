<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\ApplicationStatus;
use App\Enums\Gender;
use App\Enums\PropertyGender;
use App\Enums\RoomStatus;
use App\Models\RentalApplication;
use App\Models\RoomType;
use App\Notifications\OwnerAlerts;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends TenantController
{
    /** @return array<string, mixed> */
    public static function present(RentalApplication $a): array
    {
        return [
            'id' => $a->id,
            'number' => $a->number,
            'status' => [
                'value' => $a->status->value,
                'label' => $a->status->label(),
                'tone' => $a->status->tone(),
            ],
            'property' => $a->property->name,
            'property_slug' => $a->property->slug,
            'room_type' => $a->roomType->name,
            'room' => $a->room?->number,
            'move_in_date' => $a->move_in_date->toDateString(),
            'cycle_months' => $a->billing_cycle_months,
            'rent' => $a->quoted_rent_amount,
            'deposit' => $a->quoted_deposit_amount,
            'response_deadline_at' => $a->response_deadline_at->toIso8601String(),
            'payment_deadline_at' => $a->payment_deadline_at?->toIso8601String(),
            'pay_url' => $a->firstInvoice && $a->status === ApplicationStatus::Disetujui ? route('pay.show', $a->firstInvoice->pay_token) : null,
            'rejection_reason' => $a->rejection_reason,
            'created_at' => $a->created_at->toIso8601String(),
        ];
    }

    public function index(): Response
    {
        return Inertia::render('tenant/applications', [
            'applications' => RentalApplication::with(['property', 'roomType', 'room', 'firstInvoice'])
                ->where('applicant_id', auth()->id())->latest()->get()->map(fn ($a) => self::present($a)),
        ]);
    }

    /** Ajukan sewa (PRD SEWA-01). */
    public function store(Request $request, OwnerAlerts $alerts): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'room_type_id' => ['required', 'exists:room_types,id'],
            'move_in_date' => ['required', 'date', 'after:today', 'before_or_equal:'.today()->addDays(60)->toDateString()],
            'cycle_months' => ['required', 'in:1,3,6,12'],
            'message' => ['nullable', 'string', 'max:500'],
            'gender' => ['nullable', 'in:laki_laki,perempuan'],
            'occupation' => ['nullable', 'in:mahasiswa,pekerja,lainnya'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
        ], [
            'move_in_date.after' => 'Tanggal mulai sewa paling cepat besok.',
            'move_in_date.before_or_equal' => 'Tanggal mulai sewa paling lambat 60 hari dari sekarang.',
        ]);

        // Lengkapi profil bila belum lengkap (KP1).
        $profile = $user->tenantProfile()->firstOrCreate();
        $profile->fill(array_filter([
            'gender' => $data['gender'] ?? null,
            'occupation' => $data['occupation'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
        ]))->save();

        if (! $profile->isComplete()) {
            throw ValidationException::withMessages(['profile' => 'Lengkapi jenis kelamin, pekerjaan, dan kontak darurat terlebih dahulu.']);
        }

        $type = RoomType::with('property')->whereKey($data['room_type_id'])->firstOrFail();
        $property = $type->property;

        // Jenis kelamin harus sesuai tipe kos (KP3).
        $mismatch = ($property->gender_type === PropertyGender::Putra && $profile->gender === Gender::Perempuan)
            || ($property->gender_type === PropertyGender::Putri && $profile->gender === Gender::LakiLaki);
        if ($mismatch) {
            throw ValidationException::withMessages(['room_type_id' => "Mohon maaf, {$property->name} khusus {$property->gender_type->label()}. Silakan cari kos lain yang sesuai."]);
        }

        if (! in_array((int) $data['cycle_months'], $property->allowed_billing_cycles, true)) {
            throw ValidationException::withMessages(['cycle_months' => 'Durasi pembayaran ini tidak tersedia di kos tersebut.']);
        }

        if ($type->rooms()->where('status', RoomStatus::Tersedia)->doesntExist()) {
            throw ValidationException::withMessages(['room_type_id' => 'Tipe kamar ini sudah penuh.']);
        }

        // Satu pengajuan aktif per properti, maksimal 3 aktif (KP4).
        $active = RentalApplication::where('applicant_id', $user->id)->whereIn('status', [ApplicationStatus::Diajukan, ApplicationStatus::Disetujui]);
        if ((clone $active)->where('property_id', $property->id)->exists()) {
            throw ValidationException::withMessages(['room_type_id' => 'Anda sudah memiliki pengajuan aktif di kos ini.']);
        }
        if ($active->count() >= 3) {
            throw ValidationException::withMessages(['room_type_id' => 'Anda sudah memiliki 3 pengajuan aktif. Tunggu tanggapan pemilik atau batalkan salah satunya.']);
        }

        $cycle = (int) $data['cycle_months'];
        $rent = $cycle === 12 && $type->yearly_price ? $type->yearly_price : $type->monthly_price * $cycle;

        $application = RentalApplication::create([
            'number' => DocumentNumber::next('AJU', 'rental_applications'),
            'applicant_id' => $user->id,
            'owner_id' => $property->owner_id,
            'property_id' => $property->id,
            'room_type_id' => $type->id,
            'move_in_date' => $data['move_in_date'],
            'billing_cycle_months' => $cycle,
            'quoted_rent_amount' => $rent,
            'quoted_deposit_amount' => $property->deposit_amount,
            'message' => $data['message'] ?? null,
            'status' => ApplicationStatus::Diajukan,
            'response_deadline_at' => now()->addHours(72),
        ]);
        $alerts->newApplication($application);

        return redirect()->route('tenant.applications.index')->with('toast', [
            'type' => 'success',
            'message' => 'Pengajuan terkirim. Pemilik akan menanggapi paling lambat '.$application->response_deadline_at->translatedFormat('j M Y, H.i').' WIB.',
        ]);
    }

    public function cancel(RentalApplication $application): RedirectResponse
    {
        $this->ensureOwn($application, 'applicant_id');
        abort_unless(in_array($application->status, [ApplicationStatus::Diajukan, ApplicationStatus::Disetujui], true), 422);

        if ($application->status === ApplicationStatus::Disetujui) {
            $application->room?->update(['status' => RoomStatus::Tersedia]);
            $application->firstInvoice?->update(['status' => 'dibatalkan', 'cancelled_at' => now(), 'cancel_reason' => 'Pengajuan dibatalkan penyewa']);
        }

        $application->update(['status' => ApplicationStatus::Dibatalkan, 'cancelled_at' => now()]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengajuan dibatalkan.']);
    }
}
