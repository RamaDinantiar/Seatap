<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Tenancy\AddManualTenant;
use App\Actions\Tenancy\ChangeTenancyRate;
use App\Actions\Tenancy\MoveTenancyRoom;
use App\Actions\Tenancy\SendInvitation;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Complaint;
use App\Models\Invitation;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenancy;
use App\Support\Phone;
use App\Support\Present;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantController extends OwnerController
{
    /**
     * Penghunian sesuai filter halaman, urut properti lalu nomor kamar. Dipakai halaman dan ekspor Excel.
     *
     * @return array{0: Collection<int, Tenancy>, 1: array{properti: ?string, status: string, cari: string}}
     */
    private function filtered(Request $request): array
    {
        $propertyId = $this->selectedPropertyId($request);
        $status = (string) $request->query('status', 'aktif');
        $search = trim((string) $request->query('cari'));

        $tenancies = Tenancy::with(['tenant', 'room.roomType', 'property', 'rateChanges'])
            ->where('owner_id', auth()->id())
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$search}%"))
                ->orWhereHas('room', fn ($r) => $r->where('number', 'like', "%{$search}%"))))
            ->get()->sort(fn ($a, $b) => strcmp($a->property->name, $b->property->name) ?: strnatcmp($a->room->number, $b->room->number))->values();

        return [$tenancies, ['properti' => $propertyId, 'status' => $status, 'cari' => $search]];
    }

    public function index(Request $request): Response
    {
        [$tenancies, $filters] = $this->filtered($request);

        // Status pembayaran periode berjalan per penghunian.
        $current = Invoice::whereIn('tenancy_id', $tenancies->pluck('id'))->where('type', 'sewa')
            ->where('period_start', '<=', today()->addDays(7))->orderByDesc('period_start')->get()->unique('tenancy_id')->keyBy('tenancy_id');

        return Inertia::render('owner/tenants/index', [
            'filters' => $filters,
            'properties' => $this->propertyOptions(),
            'tenancies' => $tenancies->map(fn ($t) => [
                ...Present::tenancy($t),
                'current_invoice' => isset($current[$t->id]) ? [
                    'status' => Present::status($current[$t->id]->status),
                    'is_overdue' => $current[$t->id]->isOverdue(),
                ] : null,
            ]),
        ]);
    }

    /** Ekspor daftar penghuni sesuai filter. Kontak darurat tidak ikut (data pribadi, UU PDP). */
    public function export(Request $request): StreamedResponse
    {
        [$tenancies] = $this->filtered($request);
        $today = today();

        return Spreadsheet::download('penghuni-seatap-'.$today->format('Y-m-d').'.xlsx', [
            'Penghuni' => [
                'headers' => ['Nama', 'WhatsApp', 'Email', 'Properti', 'Kamar', 'Tipe kamar', 'Mulai sewa', 'Berakhir', 'Status', 'Tarif/bulan (Rp)', 'Durasi bayar (bulan)', 'Deposit (Rp)', 'Status deposit'],
                'rows' => $tenancies->map(fn (Tenancy $t) => [
                    $t->tenant->name,
                    ...($t->ownerCanSeePersonalData() ? [$t->tenant->phone ? '0'.substr($t->tenant->phone, 3) : null, $t->tenant->email] : [null, null]),
                    $t->property->name, $t->room->number, $t->room->roomType?->name,
                    $t->start_date, $t->end_date, $t->status->label(),
                    $t->rentAmountOn($today), $t->billing_cycle_months, $t->deposit_amount, $t->deposit_status->label(),
                ]),
                'formats' => [9 => Spreadsheet::MONEY, 11 => Spreadsheet::MONEY],
            ],
        ]);
    }

    public function show(Tenancy $tenancy): Response
    {
        $this->ensureOwn($tenancy);
        $tenancy->load(['tenant.tenantProfile', 'room.roomType', 'property', 'rateChanges']);
        $profile = $tenancy->tenant->tenantProfile;

        // Histori hunian di properti milik pemilik ini (PRD OWN-TEN-02 KP2).
        $history = Tenancy::with(['room', 'property', 'rateChanges'])->where('owner_id', auth()->id())->where('tenant_id', $tenancy->tenant_id)
            ->orderByDesc('start_date')->get()->map(fn ($t) => Present::tenancy($t));

        return Inertia::render('owner/tenants/show', [
            'tenancy' => Present::tenancy($tenancy),
            // Lewat 12 bulan setelah sewa berakhir, profil & kontak darurat tidak ditampilkan lagi (PRD OWN-TEN-02 KP6).
            'personalDataHidden' => ! $tenancy->ownerCanSeePersonalData(),
            'profile' => ! $tenancy->ownerCanSeePersonalData() ? null : [
                'gender' => $profile?->gender?->label(),
                'occupation' => $profile?->occupation?->label(),
                'institution' => $profile?->institution,
                'emergency_contact_name' => $profile?->emergency_contact_name,
                'emergency_contact_phone' => $profile?->emergency_contact_phone,
                'emergency_contact_relation' => $profile?->emergency_contact_relation,
            ],
            'invoices' => Invoice::with('room')->where('tenancy_id', $tenancy->id)->orderByDesc('due_date')->get()->map(fn ($i) => Present::invoice($i)),
            'complaints' => Complaint::with('room')->where('tenancy_id', $tenancy->id)->latest()->get()->map(fn ($c) => Present::complaint($c)),
            'history' => $history,
            'rateChanges' => $tenancy->rateChanges->sortBy('effective_from')->values()->map(fn ($c) => [
                'id' => $c->id,
                'rent_amount' => $c->rent_amount,
                'effective_from' => $c->effective_from->toDateString(),
                'is_upcoming' => $c->effective_from->isAfter(today()),
            ]),
            'rateOptions' => collect(ChangeTenancyRate::effectiveOptions($tenancy))->map->toDateString(),
            'availableRooms' => $tenancy->status === TenancyStatus::Berakhir ? [] : $this->availableRooms(),
            'invitation' => $this->invitationState($tenancy),
            'inviteLink' => session('invite_link'),
            'previous' => $tenancy->previous_tenancy_id ? ['id' => $tenancy->previous_tenancy_id] : null,
        ]);
    }

    /** Form tambah penghuni manual (PRD OWN-TEN-01, UI/UX Brief 6.5). */
    public function create(): Response
    {
        return Inertia::render('owner/tenants/create', [
            'rooms' => $this->availableRooms(),
            'genders' => collect(Gender::cases())->map(fn ($g) => ['value' => $g->value, 'label' => $g->label()]),
            'today' => today()->toDateString(),
        ]);
    }

    public function store(Request $request, AddManualTenant $add): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'room_id' => ['required', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'rent_amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'billing_cycle_months' => ['required', 'in:1,3,6,12'],
            'first_period_start' => ['required', 'date'],
            'deposit_amount' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'deposit_status' => ['required', 'in:belum_dibayar,dibayar'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:40'],
        ], [], [
            'name' => 'nama', 'phone' => 'nomor WhatsApp', 'room_id' => 'kamar', 'start_date' => 'tanggal mulai sewa',
            'end_date' => 'tanggal berakhir', 'rent_amount' => 'tarif sewa', 'billing_cycle_months' => 'durasi pembayaran',
            'first_period_start' => 'periode tagihan pertama', 'deposit_amount' => 'deposit',
        ]);

        $data['phone'] = Phone::normalize($data['phone'])
            ?? throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp belum valid. Gunakan format 08xxxxxxxxxx.']);
        $data['email'] = isset($data['email']) ? strtolower($data['email']) : null;

        abort_unless(Room::whereKey($data['room_id'])->whereHas('property', fn ($q) => $q->where('owner_id', auth()->id()))->exists(), 404);

        ['tenancy' => $tenancy, 'invite_url' => $url] = $add->handle($request->user(), [
            'email' => null, 'gender' => null, 'end_date' => null,
            'emergency_contact_name' => null, 'emergency_contact_phone' => null, 'emergency_contact_relation' => null,
            ...$data,
        ]);
        $tenancy->load('room');

        $message = $url
            ? "Penghuni Kamar {$tenancy->room->number} ditambahkan. Bagikan link undangan ke ".Phone::mask($data['phone']).'.'
            : "Penghuni Kamar {$tenancy->room->number} ditautkan ke akun {$tenancy->tenant->name} yang sudah terdaftar.";

        return redirect()->route('owner.tenants.show', $tenancy)
            ->with('invite_link', $url)
            ->with('toast', ['type' => 'success', 'message' => $message]);
    }

    /** Kirim ulang undangan (PRD AUTH-04 KP4): token baru, link lama tidak berlaku. */
    public function resendInvitation(Request $request, Tenancy $tenancy, SendInvitation $send): RedirectResponse
    {
        $this->ensureOwn($tenancy);
        abort_unless($tenancy->tenant->status === 'diundang' && $tenancy->status !== TenancyStatus::Berakhir, 422);

        return back()->with('invite_link', $send->handle($tenancy, $request->user()))
            ->with('toast', ['type' => 'success', 'message' => 'Link undangan baru dibuat. Link sebelumnya tidak berlaku lagi.']);
    }

    /** Pindah kamar (PRD OWN-TEN-02 KP4). */
    public function move(Request $request, Tenancy $tenancy, MoveTenancyRoom $move): RedirectResponse
    {
        $this->ensureOwn($tenancy);

        $data = $request->validate([
            'room_id' => ['required', 'string'],
            'move_date' => ['required', 'date'],
            'rent_amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ], [], ['room_id' => 'kamar tujuan', 'move_date' => 'tanggal pindah', 'rent_amount' => 'tarif']);

        $room = Room::whereKey($data['room_id'])->whereHas('property', fn ($q) => $q->where('owner_id', auth()->id()))->firstOrFail();
        $new = $move->handle($tenancy, $room, CarbonImmutable::parse($data['move_date']), (int) $data['rent_amount']);

        return redirect()->route('owner.tenants.show', $new)->with('toast', [
            'type' => 'success', 'message' => "{$tenancy->tenant->name} pindah ke Kamar {$room->number} mulai ".CarbonImmutable::parse($data['move_date'])->translatedFormat('j M Y').'.',
        ]);
    }

    /** Ubah tarif mulai periode tertentu (PRD OWN-PROP KP6). */
    public function changeRate(Request $request, Tenancy $tenancy, ChangeTenancyRate $change): RedirectResponse
    {
        $this->ensureOwn($tenancy);

        $data = $request->validate([
            'rent_amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'effective_from' => ['required', 'date'],
        ], [], ['rent_amount' => 'tarif baru', 'effective_from' => 'mulai berlaku']);

        $from = CarbonImmutable::parse($data['effective_from']);
        $change->handle($tenancy, (int) $data['rent_amount'], $from, $request->user());

        return back()->with('toast', ['type' => 'success', 'message' => 'Tarif baru berlaku untuk tagihan periode '.$from->translatedFormat('j M Y').' dan seterusnya.']);
    }

    /** Perpanjang sewa atau ubah tanggal berakhir (PRD OWN-TEN-02 KP5). */
    public function updateTerm(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $this->ensureOwn($tenancy);
        abort_if($tenancy->status === TenancyStatus::Berakhir, 422);

        $data = $request->validate([
            'end_date' => ['nullable', 'date', 'after:today', 'after:'.$tenancy->start_date->toDateString()],
        ], [
            'end_date.after' => 'Tanggal berakhir harus setelah hari ini. Untuk mengakhiri sewa sekarang, gunakan "Akhiri sewa".',
        ], ['end_date' => 'tanggal berakhir']);

        $endDate = isset($data['end_date']) ? CarbonImmutable::parse($data['end_date']) : null;

        DB::transaction(function () use ($tenancy, $endDate) {
            $tenancy->update(['end_date' => $endDate]);

            if ($endDate) {
                Invoice::where('tenancy_id', $tenancy->id)->unpaid()->where('period_start', '>', $endDate)->update([
                    'status' => InvoiceStatus::Dibatalkan, 'cancelled_at' => now(), 'cancel_reason' => 'Masa sewa diubah',
                ]);
            }
        });

        return back()->with('toast', ['type' => 'success', 'message' => $endDate
            ? 'Masa sewa berakhir '.$endDate->translatedFormat('j M Y').'.'
            : 'Sewa berjalan tanpa tanggal berakhir.']);
    }

    /**
     * Kamar Tersedia milik pemilik, untuk penempatan penghuni baru atau pindah kamar.
     *
     * @return list<array{id: string, number: string, type: ?string, property: string, price: int, deposit: int}>
     */
    private function availableRooms(): array
    {
        return array_values(Room::with(['property', 'roomType'])->where('status', RoomStatus::Tersedia)
            ->whereHas('property', fn ($q) => $q->where('owner_id', auth()->id()))
            ->get()->sort(fn ($a, $b) => strcmp($a->property->name, $b->property->name) ?: strnatcmp($a->number, $b->number))
            ->map(fn (Room $r) => [
                'id' => $r->id,
                'number' => $r->number,
                'type' => $r->roomType?->name,
                'property' => $r->property->name,
                'price' => $r->price(),
                'deposit' => (int) ($r->property->deposit_amount ?? 0),
            ])->all());
    }

    /** @return array{status: string, expires_at: string, last_sent_at: string, send_count: int}|null */
    private function invitationState(Tenancy $tenancy): ?array
    {
        if ($tenancy->tenant->status !== 'diundang') {
            return null;
        }

        $invitation = Invitation::where('tenancy_id', $tenancy->id)->whereNull('accepted_at')->latest('last_sent_at')->first();

        return $invitation ? [
            'status' => $invitation->isUsable() ? 'menunggu' : 'kedaluwarsa',
            'expires_at' => $invitation->expires_at->toIso8601String(),
            'last_sent_at' => $invitation->last_sent_at->toIso8601String(),
            'send_count' => $invitation->send_count,
        ] : ['status' => 'belum', 'expires_at' => '', 'last_sent_at' => '', 'send_count' => 0];
    }

    /** Akhiri sewa (PRD OWN-TEN-02 KP3). */
    public function end(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $this->ensureOwn($tenancy);
        abort_if($tenancy->status === TenancyStatus::Berakhir, 422);

        $data = $request->validate([
            'end_date' => ['required', 'date', 'after_or_equal:'.$tenancy->start_date->toDateString()],
            'reason' => ['required', 'in:masa_sewa_habis,pindah_kos,pelanggaran,lainnya'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['end_date' => 'tanggal berakhir', 'reason' => 'alasan']);

        $endDate = CarbonImmutable::parse($data['end_date']);

        DB::transaction(function () use ($tenancy, $data, $endDate) {
            $endsNow = $endDate->lte(today());
            $tenancy->update([
                'end_date' => $endDate,
                'end_reason' => $data['reason'],
                'end_note' => $data['note'] ?? null,
                'status' => $endsNow ? TenancyStatus::Berakhir : $tenancy->status,
                'ended_at' => $endsNow ? now() : null,
            ]);

            // Tagihan belum lunas untuk periode setelah tanggal berakhir dibatalkan otomatis.
            Invoice::where('tenancy_id', $tenancy->id)->unpaid()->where('period_start', '>', $endDate)->update([
                'status' => InvoiceStatus::Dibatalkan, 'cancelled_at' => now(), 'cancel_reason' => 'Sewa berakhir',
            ]);

            if ($endsNow) {
                $tenancy->room->update(['status' => RoomStatus::Tersedia]);
            }
        });

        return redirect()->route('owner.tenants.show', $tenancy)->with('toast', [
            'type' => 'success', 'message' => "Sewa Kamar {$tenancy->room->number} berakhir pada {$endDate->translatedFormat('j M Y')}.",
        ]);
    }
}
