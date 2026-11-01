<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Rental\ApproveApplication;
use App\Enums\ApplicationStatus;
use App\Enums\RoomStatus;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends OwnerController
{
    public function index(Request $request): Response
    {
        $tab = $request->query('tab', 'baru');
        $statuses = match ($tab) {
            'menunggu' => [ApplicationStatus::Disetujui],
            'selesai' => [ApplicationStatus::Selesai],
            'lainnya' => [ApplicationStatus::Ditolak, ApplicationStatus::Dibatalkan, ApplicationStatus::Kedaluwarsa],
            default => [ApplicationStatus::Diajukan],
        };

        $applications = RentalApplication::with(['applicant.tenantProfile', 'property', 'roomType', 'room'])
            ->where('owner_id', auth()->id())->whereIn('status', $statuses)->latest()->get();

        $availableRooms = Room::whereIn('room_type_id', $applications->pluck('room_type_id'))->where('status', RoomStatus::Tersedia)
            ->get()->groupBy('room_type_id')->map(fn ($rooms) => $rooms->sortBy('number', SORT_NATURAL)->map(fn ($r) => ['id' => $r->id, 'number' => $r->number, 'floor' => $r->floor])->values());

        return Inertia::render('owner/applications', [
            'tab' => $tab,
            'counts' => RentalApplication::where('owner_id', auth()->id())->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'applications' => $applications->map(fn (RentalApplication $a) => [
                'id' => $a->id,
                'number' => $a->number,
                'status' => ['value' => $a->status->value, 'label' => $a->status->label(), 'tone' => $a->status->tone()],
                'applicant' => [
                    'name' => $a->applicant->name,
                    'gender' => $a->applicant->tenantProfile?->gender?->label(),
                    'occupation' => $a->applicant->tenantProfile?->occupation?->label(),
                    'institution' => $a->applicant->tenantProfile?->institution,
                    'phone_masked' => Phone::mask($a->applicant->phone),
                ],
                'property' => $a->property->name,
                'room_type' => $a->roomType->name,
                'room_type_id' => $a->room_type_id,
                'room' => $a->room?->number,
                'move_in_date' => $a->move_in_date->toDateString(),
                'cycle_months' => $a->billing_cycle_months,
                'rent' => $a->quoted_rent_amount,
                'deposit' => $a->quoted_deposit_amount,
                'message' => $a->message,
                'response_deadline_at' => $a->response_deadline_at->toIso8601String(),
                'payment_deadline_at' => $a->payment_deadline_at?->toIso8601String(),
                'created_at' => $a->created_at->toIso8601String(),
                'available_rooms' => $availableRooms[$a->room_type_id] ?? [],
            ]),
        ]);
    }

    public function approve(Request $request, RentalApplication $application, ApproveApplication $approve): RedirectResponse
    {
        $this->ensureOwn($application);
        abort_unless($application->status === ApplicationStatus::Diajukan, 422);

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'hold_hours' => ['required', 'integer', 'between:6,72'],
        ], ['room_id.required' => 'Pilih nomor kamar terlebih dahulu.']);

        $approve->handle($application, Room::whereKey($data['room_id'])->firstOrFail(), $data['hold_hours']);

        return back()->with('toast', ['type' => 'success', 'message' => "Pengajuan disetujui. Tagihan pertama sudah dikirim ke {$application->applicant->firstName()}."]);
    }

    public function reject(Request $request, RentalApplication $application): RedirectResponse
    {
        $this->ensureOwn($application);
        abort_unless($application->status === ApplicationStatus::Diajukan, 422);

        $data = $request->validate([
            'reason' => ['required', 'in:kamar_tidak_tersedia,tidak_sesuai_kriteria,lainnya'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $application->update([
            'status' => ApplicationStatus::Ditolak,
            'responded_at' => now(),
            'rejection_reason' => $data['reason'],
            'rejection_note' => $data['note'] ?? null,
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengajuan ditolak dan pemohon sudah diberi tahu.']);
    }
}
