<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Billing\CreateInvoice;
use App\Actions\Billing\MarkInvoicePaid;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentStatus;
use App\Enums\TenancyStatus;
use App\Models\Invoice;
use App\Models\Tenancy;
use App\Notifications\WhatsAppOutbox;
use App\Support\Present;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends OwnerController
{
    /**
     * Filter daftar tagihan, dipakai halaman dan ekspor Excel.
     *
     * @return array{0: Builder<Invoice>, 1: array{properti: ?string, periode: ?string, status: mixed, terlambat: bool, cari: string}}
     */
    private function filtered(Request $request): array
    {
        $propertyId = $this->selectedPropertyId($request);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('periode')) ? (string) $request->query('periode') : null;
        $status = $request->query('status');
        $overdueOnly = $request->boolean('terlambat');
        $search = trim((string) $request->query('cari'));

        $query = Invoice::where('owner_id', auth()->id())->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($month, fn ($q) => $q->whereBetween('due_date', [CarbonImmutable::parse($month.'-01'), CarbonImmutable::parse($month.'-01')->endOfMonth()]))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($overdueOnly, fn ($q) => $q->unpaid()->where('due_date', '<', today()))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', "%{$search}%")
                ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$search}%"))
                ->orWhereHas('room', fn ($r) => $r->where('number', 'like', "%{$search}%"))))
            ->orderByDesc('due_date')->orderBy('number');

        return [$query, ['properti' => $propertyId, 'periode' => $month, 'status' => $status, 'terlambat' => $overdueOnly, 'cari' => $search]];
    }

    public function index(Request $request): Response
    {
        [$query, $filters] = $this->filtered($request);
        $propertyId = $filters['properti'];

        $base = Invoice::where('owner_id', auth()->id())->when($propertyId, fn ($q) => $q->where('property_id', $propertyId));

        $invoices = $query->with(['tenant', 'room', 'property', 'items', 'payments'])->paginate(20)->withQueryString();

        // Ringkasan bulan ini (UI/UX Brief 6.6).
        $thisMonth = (clone $base)->whereBetween('due_date', [today()->startOfMonth(), today()->endOfMonth()])->where('status', '!=', 'dibatalkan')->get();
        $overdue = (clone $base)->unpaid()->where('due_date', '<', today())->get();

        return Inertia::render('owner/invoices/index', [
            'filters' => $filters,
            'properties' => $this->propertyOptions(),
            'statuses' => InvoiceStatus::options(),
            'summary' => [
                'total' => ['count' => $thisMonth->count(), 'amount' => (int) $thisMonth->sum('total_amount')],
                'paid' => ['count' => $thisMonth->where('status', InvoiceStatus::Lunas)->count(), 'amount' => (int) $thisMonth->where('status', InvoiceStatus::Lunas)->sum('total_amount')],
                'unpaid' => ['count' => $thisMonth->filter->isPayable()->count(), 'amount' => (int) $thisMonth->filter->isPayable()->sum('total_amount')],
                'overdue' => ['count' => $overdue->count(), 'amount' => (int) $overdue->sum('total_amount')],
            ],
            'invoices' => [
                'data' => collect($invoices->items())->map(fn ($i) => Present::invoice($i)),
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'total' => $invoices->total(),
            ],
            'tenancies' => Tenancy::with(['tenant', 'room', 'property'])->where('owner_id', auth()->id())->where('status', TenancyStatus::Aktif)->get()
                ->map(fn ($t) => ['id' => $t->id, 'label' => "{$t->tenant->name} · Kamar {$t->room->number} · {$t->property->name}"]),
        ]);
    }

    /** Ekspor daftar tagihan sesuai filter yang sedang dipakai. */
    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->filtered($request);

        $rows = $query->with(['tenant', 'room', 'property', 'payments'])->lazy(200)->map(function (Invoice $i) {
            $paid = $i->payments->firstWhere('status', PaymentStatus::Berhasil);

            return [
                $i->number, $i->property->name, $i->room->number, $i->tenant->name, $i->type->label(), $i->periodLabel(),
                $i->due_date, $i->total_amount, $i->isOverdue() ? 'Terlambat' : $i->status->label(),
                $i->paid_at, $paid ? ($paid->channel === 'manual' ? 'Manual' : 'Online') : null, $paid?->method,
            ];
        });

        return Spreadsheet::download('tagihan-seatap-'.today()->format('Y-m-d').'.xlsx', [
            'Tagihan' => [
                'headers' => ['Nomor', 'Properti', 'Kamar', 'Penghuni', 'Jenis', 'Periode', 'Jatuh tempo', 'Total (Rp)', 'Status', 'Tanggal lunas', 'Cara bayar', 'Metode'],
                'rows' => $rows,
                'formats' => [7 => Spreadsheet::MONEY],
            ],
        ]);
    }

    /** Tagihan manual (PRD OWN-INV-02). */
    public function store(Request $request, CreateInvoice $create): RedirectResponse
    {
        $data = $request->validate([
            'tenancy_id' => ['required', 'exists:tenancies,id'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:160'],
            'items.*.amount' => ['required', 'integer', 'min:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['tenancy_id' => 'penghuni', 'due_date' => 'jatuh tempo', 'items.*.description' => 'deskripsi', 'items.*.amount' => 'nominal']);

        $tenancy = Tenancy::with(['tenant', 'room.property'])->whereKey($data['tenancy_id'])->firstOrFail();
        $this->ensureOwn($tenancy);

        $invoice = $create->handle(InvoiceType::Tambahan, $tenancy->tenant, $tenancy->room,
            array_values(array_map(fn (array $i) => ['kind' => 'lainnya', 'description' => (string) $i['description'], 'unit_amount' => (int) $i['amount']], Arr::wrap($data['items']))),
            CarbonImmutable::parse($data['due_date']),
            ['tenancy_id' => $tenancy->id, 'created_by' => auth()->id(), 'notes' => $data['notes'] ?? null]);

        return back()->with('toast', ['type' => 'success', 'message' => "Tagihan {$invoice->number} dibuat dan link bayar dikirim ke {$tenancy->tenant->firstName()}."]);
    }

    public function markPaid(Request $request, Invoice $invoice, MarkInvoicePaid $markPaid): RedirectResponse
    {
        $this->ensureOwn($invoice);
        $data = $request->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Catatan wajib diisi, contoh: "Dibayar tunai ke penjaga kos".']);

        if (! $invoice->isPayable()) {
            throw ValidationException::withMessages(['note' => 'Tagihan ini tidak dapat ditandai lunas.']);
        }

        $markPaid->manually($invoice, auth()->user(), $data['note']);

        return back()->with('toast', ['type' => 'success', 'message' => "Tagihan {$invoice->number} ditandai lunas (manual)."]);
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->ensureOwn($invoice);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Alasan pembatalan wajib diisi.']);

        if (! in_array($invoice->status, [InvoiceStatus::BelumDibayar, InvoiceStatus::Gagal, InvoiceStatus::Kedaluwarsa], true)) {
            throw ValidationException::withMessages(['reason' => 'Tagihan yang sedang diproses atau sudah lunas tidak dapat dibatalkan.']);
        }

        $invoice->update(['status' => InvoiceStatus::Dibatalkan, 'cancelled_at' => now(), 'cancel_reason' => $data['reason']]);

        return back()->with('toast', ['type' => 'success', 'message' => "Tagihan {$invoice->number} dibatalkan."]);
    }

    /** Kirim ulang link bayar, maksimal 3 kali per hari (PRD OWN-INV-03 KP4). */
    public function resend(Invoice $invoice, WhatsAppOutbox $outbox): RedirectResponse
    {
        $this->ensureOwn($invoice);
        $key = "resend:{$invoice->id}:".today()->toDateString();
        $count = Cache::get($key, 0);

        if ($count >= 3) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Link bayar sudah dikirim ulang 3 kali hari ini. Coba lagi besok.']);
        }

        Cache::put($key, $count + 1, now()->endOfDay());
        $outbox->queue($invoice->tenant, 'pengingat_tagihan', [
            $invoice->number, 'Rp'.number_format($invoice->total_amount, 0, ',', '.'),
            $invoice->due_date->translatedFormat('j M Y'), route('pay.show', $invoice->pay_token),
        ], $invoice);

        return back()->with('toast', ['type' => 'success', 'message' => "Pengingat untuk {$invoice->tenant->firstName()} masuk antrean WhatsApp. Selama WhatsApp belum tersambung, salin link bayar bila mendesak."]);
    }
}
