<?php

namespace App\Http\Controllers\Owner;

use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\RoomType;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends OwnerController
{
    public function index(Request $request): Response
    {
        $propertyId = $this->selectedPropertyId($request);

        $rooms = Room::with([
            'roomType', 'property',
            'tenancies' => fn ($q) => $q->whereIn('status', [TenancyStatus::Aktif, TenancyStatus::AkanDatang])->with('tenant'),
        ])
            ->whereHas('property', fn ($q) => $q->where('owner_id', auth()->id()))
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('tipe'), fn ($q, $t) => $q->where('room_type_id', $t))
            ->get()
            ->sort(fn (Room $a, Room $b) => strcmp($a->property->name, $b->property->name) ?: ($a->floor <=> $b->floor) ?: strnatcmp($a->number, $b->number))
            ->values();

        $invoiceStatus = Invoice::whereIn('room_id', $rooms->pluck('id'))->latest('due_date')->get()->unique('room_id')->keyBy('room_id');

        return Inertia::render('owner/rooms/index', [
            'filters' => ['properti' => $propertyId, 'status' => $request->query('status'), 'tipe' => $request->query('tipe')],
            'properties' => $this->propertyOptions(),
            'roomTypes' => RoomType::whereHas('property', fn ($q) => $q->where('owner_id', auth()->id()))->with('property:id,name')->get()
                ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'property_id' => $t->property_id, 'property' => $t->property->name]),
            'rooms' => $rooms->map(function (Room $room) use ($invoiceStatus) {
                $tenancy = $room->tenancies->first();
                $invoice = $invoiceStatus[$room->id] ?? null;

                return [
                    'id' => $room->id,
                    'number' => $room->number,
                    'floor' => $room->floor,
                    'status' => Present::status($room->status),
                    'type' => $room->roomType->name,
                    'property' => $room->property->name,
                    'property_id' => $room->property_id,
                    'price' => $room->price(),
                    'tenant' => $tenancy?->tenant->name,
                    'tenancy_id' => $tenancy?->id,
                    'last_invoice' => $invoice ? ['period' => $invoice->periodLabel(), 'status' => Present::status($invoice->status), 'total' => $invoice->total_amount] : null,
                ];
            }),
        ]);
    }

    /** Tambah kamar massal: nomor awal + jumlah (PRD OWN-ROOM-01 KP4). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_type_id' => ['required', 'exists:room_types,id'],
            'start' => ['required', 'integer', 'min:0'],
            'count' => ['required', 'integer', 'between:1,100'],
            'floor' => ['nullable', 'integer', 'between:0,50'],
            'prefix' => ['nullable', 'string', 'max:5'],
        ], [], ['start' => 'nomor awal', 'count' => 'jumlah']);

        $type = RoomType::with('property')->whereKey($data['room_type_id'])->firstOrFail();
        $this->ensureOwn($type->property);

        $numbers = collect(range($data['start'], $data['start'] + $data['count'] - 1))->map(fn ($n) => ($data['prefix'] ?? '').$n);
        $existing = Room::withTrashed()->where('property_id', $type->property_id)->whereIn('number', $numbers)->pluck('number');

        if ($existing->isNotEmpty()) {
            throw ValidationException::withMessages(['start' => 'Nomor kamar '.$existing->implode(', ').' sudah dipakai di properti ini.']);
        }

        foreach ($numbers as $number) {
            $type->rooms()->create(['property_id' => $type->property_id, 'number' => $number, 'floor' => $data['floor'] ?? null]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => "{$numbers->count()} kamar ditambahkan."]);
    }

    /** Pemilik hanya dapat mengubah Tersedia ↔ Maintenance (PRD OWN-ROOM-01 KP3). */
    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        $this->ensureOwn($room->property);
        $data = $request->validate(['status' => ['required', Rule::in([RoomStatus::Tersedia->value, RoomStatus::Maintenance->value])]]);

        if (! in_array($room->status, [RoomStatus::Tersedia, RoomStatus::Maintenance], true)) {
            throw ValidationException::withMessages(['status' => 'Status kamar Dipesan atau Terisi diatur otomatis oleh sistem.']);
        }

        $room->update(['status' => $data['status']]);

        return back()->with('toast', ['type' => 'success', 'message' => "Kamar {$room->number} sekarang ".RoomStatus::from($data['status'])->label().'.']);
    }
}
