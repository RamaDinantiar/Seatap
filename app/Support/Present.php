<?php

namespace App\Support;

use App\Enums\Contracts\Labeled;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\User;
use BackedEnum;

/** Bentuk data untuk props Inertia. Satu tempat agar kartu & tabel konsisten. */
class Present
{
    /** @return array{value: string, label: string, tone: string} */
    public static function status(BackedEnum&Labeled $status): array
    {
        return [
            'value' => (string) $status->value,
            'label' => $status->label(),
            'tone' => method_exists($status, 'tone') ? $status->tone() : 'neutral',
        ];
    }

    /** Kartu kos publik (PRD PUB-02). Tidak pernah memuat alamat lengkap. */
    /**
     * @param  array<mixed>  $favoriteIds  ID properti favorit pengguna (hanya dipakai untuk in_array)
     * @return array<string, mixed>
     */
    public static function propertyCard(Property $property, ?float $distanceKm = null, array $favoriteIds = []): array
    {
        $types = $property->roomTypes;
        $available = (int) $types->sum('available_count');
        $facilities = $types->flatMap->facilities->merge($property->facilities)->unique('id')->take(4);
        $minSize = $types->min('size_m2');

        return [
            'id' => $property->id,
            'slug' => $property->slug,
            'name' => $property->name,
            'gender' => self::status($property->gender_type),
            'is_exclusive' => $property->is_exclusive,
            'area' => $property->publicArea(),
            'district' => $property->district,
            'city' => $property->city,
            'distance_km' => $distanceKm !== null ? round($distanceKm, 1) : null,
            'price_from' => (int) $types->min('monthly_price'),
            'available_rooms' => $available,
            'size_m2' => $minSize,
            'photo' => $property->coverUrl(),
            'photos' => $property->photos->map(fn ($p) => ['url' => $p->url(), 'caption' => $p->caption])->values(),
            'facilities' => $facilities->map(fn ($f) => ['name' => $f->name, 'icon' => $f->icon])->values(),
            'lat' => $property->public_lat,
            'lng' => $property->public_lng,
            'is_favorite' => in_array($property->id, $favoriteIds, true),
        ];
    }

    /** @return array<string, mixed> */
    public static function invoice(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'type' => self::status($invoice->type),
            'status' => self::status($invoice->status),
            'is_overdue' => $invoice->isOverdue(),
            'overdue_days' => $invoice->isOverdue() ? (int) $invoice->due_date->diffInDays(today()) : 0,
            'period' => $invoice->periodLabel(),
            'period_start' => $invoice->period_start?->toDateString(),
            'period_end' => $invoice->period_end?->toDateString(),
            'issue_date' => $invoice->issue_date->toDateString(),
            'due_date' => $invoice->due_date->toDateString(),
            'payable_until' => $invoice->payable_until?->toIso8601String(),
            'total' => $invoice->total_amount,
            'paid_at' => $invoice->paid_at?->toIso8601String(),
            'paid_via' => $invoice->paid_via,
            'manual_note' => $invoice->manual_payment_note,
            'pay_url' => route('pay.show', $invoice->pay_token),
            'is_payable' => $invoice->isPayable(),
            'tenant' => $invoice->relationLoaded('tenant') ? ['id' => $invoice->tenant->id, 'name' => $invoice->tenant->name] : null,
            'room' => $invoice->relationLoaded('room') ? $invoice->room->number : null,
            'property' => $invoice->relationLoaded('property') ? $invoice->property->name : null,
            'items' => $invoice->relationLoaded('items') ? $invoice->items->map(fn ($i) => [
                'kind' => $i->kind, 'description' => $i->description, 'quantity' => $i->quantity, 'amount' => $i->amount,
            ]) : [],
            'payments' => $invoice->relationLoaded('payments') ? $invoice->payments->map(fn ($p) => [
                'id' => $p->id,
                'channel' => $p->channel,
                'method' => $p->method,
                'amount' => $p->amount,
                'status' => self::status($p->status),
                'paid_at' => $p->paid_at?->toIso8601String(),
                'created_at' => $p->created_at->toIso8601String(),
            ]) : [],
        ];
    }

    /** @return array<string, mixed> */
    public static function tenancy(Tenancy $tenancy): array
    {
        return [
            'id' => $tenancy->id,
            'status' => self::status($tenancy->status),
            'start_date' => $tenancy->start_date->toDateString(),
            'end_date' => $tenancy->end_date?->toDateString(),
            'rent_amount' => $tenancy->rentAmountOn(today()),
            'cycle_months' => $tenancy->billing_cycle_months,
            'source' => $tenancy->source,
            'deposit_amount' => $tenancy->deposit_amount,
            'deposit_status' => $tenancy->deposit_status->label(),
            'next_period_start' => $tenancy->next_period_start->toDateString(),
            // Pemilik tidak lagi melihat kontak penghuni > 12 bulan setelah sewa berakhir; penghuni sendiri tetap melihatnya.
            'tenant' => $tenancy->relationLoaded('tenant')
                ? (auth()->id() === $tenancy->tenant_id || $tenancy->ownerCanSeePersonalData() ? self::person($tenancy->tenant) : self::personRedacted($tenancy->tenant))
                : null,
            'room' => $tenancy->relationLoaded('room') ? [
                'id' => $tenancy->room->id,
                'number' => $tenancy->room->number,
                'floor' => $tenancy->room->floor,
                'type' => $tenancy->room->roomType?->name,
            ] : null,
            'property' => $tenancy->relationLoaded('property') ? ['id' => $tenancy->property->id, 'name' => $tenancy->property->name] : null,
        ];
    }

    /** @return array<string, mixed> */
    public static function person(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'phone_masked' => Phone::mask($user->phone),
            'whatsapp_url' => $user->phone ? 'https://wa.me/'.ltrim($user->phone, '+') : null,
        ];
    }

    /** @return array<string, mixed> hanya nama; kontak disembunyikan (PRD OWN-TEN-02 KP6). */
    public static function personRedacted(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'email' => null, 'phone' => null, 'phone_masked' => '', 'whatsapp_url' => null, 'redacted' => true];
    }

    /** @return array<string, mixed> */
    public static function complaint(Complaint $complaint): array
    {
        return [
            'id' => $complaint->id,
            'number' => $complaint->number,
            'title' => $complaint->title,
            'description' => $complaint->description,
            'category' => self::status($complaint->category),
            'status' => self::status($complaint->status),
            'created_at' => $complaint->created_at->toIso8601String(),
            'room' => $complaint->relationLoaded('room') ? $complaint->room->number : null,
            'property' => $complaint->relationLoaded('property') ? $complaint->property->name : null,
            'tenant' => $complaint->relationLoaded('tenant') ? $complaint->tenant->name : null,
            // Foto keluhan awal; foto tanggapan ikut di setiap update. URL bertanda tangan, berlaku 10 menit.
            'photos' => $complaint->relationLoaded('photos') ? $complaint->photos->whereNull('complaint_update_id')->map(fn ($p) => ['id' => $p->id, 'url' => $p->signedUrl()])->values() : [],
            'updates' => $complaint->relationLoaded('updates') ? $complaint->updates->map(fn ($u) => [
                'id' => $u->id,
                'photos' => $complaint->relationLoaded('photos') ? $complaint->photos->where('complaint_update_id', $u->id)->map(fn ($p) => ['id' => $p->id, 'url' => $p->signedUrl()])->values() : [],
                'author' => $u->author->name,
                'is_owner' => $u->author->isOwner(),
                'to_status' => $u->to_status ? self::status($u->to_status) : null,
                'message' => $u->message,
                'created_at' => $u->created_at->toIso8601String(),
            ]) : [],
        ];
    }
}
