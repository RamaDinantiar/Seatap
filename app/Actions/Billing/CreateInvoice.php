<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\User;
use App\Support\DocumentNumber;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateInvoice
{
    /**
     * @param  list<array{kind: string, description: string, quantity?: int, unit_amount: int}>  $items
     * @param  array<string, mixed>  $attributes  period_start, period_end, tenancy_id, application_id, payable_until, created_by, notes
     */
    public function handle(InvoiceType $type, User $tenant, Room $room, array $items, CarbonInterface $dueDate, array $attributes = []): Invoice
    {
        return DB::transaction(function () use ($type, $tenant, $room, $items, $dueDate, $attributes) {
            $lines = collect($items)->values()->map(function (array $item, int $index) {
                $quantity = $item['quantity'] ?? 1;

                return [
                    'kind' => $item['kind'],
                    'description' => $item['description'],
                    'quantity' => $quantity,
                    'unit_amount' => $item['unit_amount'],
                    'amount' => $quantity * $item['unit_amount'],
                    'sort_order' => $index,
                ];
            });

            $discount = (int) abs($lines->where('kind', 'diskon')->sum('amount'));
            $subtotal = (int) $lines->where('kind', '!=', 'diskon')->sum('amount');

            $invoice = Invoice::create([
                'number' => DocumentNumber::next('INV', 'invoices'),
                'type' => $type,
                'owner_id' => $room->property->owner_id,
                'property_id' => $room->property_id,
                'tenant_id' => $tenant->id,
                'room_id' => $room->id,
                'issue_date' => $attributes['issue_date'] ?? today(),
                'due_date' => $dueDate,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $subtotal - $discount,
                'status' => InvoiceStatus::BelumDibayar,
                // Token acak 256 bit untuk link bayar tanpa login (PRD PAY-02).
                'pay_token' => Str::random(48),
                'pay_token_expires_at' => $dueDate->copy()->addDays(30)->endOfDay(),
                ...collect($attributes)->only(['period_start', 'period_end', 'tenancy_id', 'application_id', 'payable_until', 'created_by', 'notes'])->all(),
            ]);

            $invoice->items()->createMany($lines->all());

            return $invoice;
        });
    }
}
