<?php

namespace App\Http\Controllers\Owner;

use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan bulanan (PRD OWN-REP-01). */
class ReportController extends OwnerController
{
    /** @return array{0: ?string, 1: string, 2: CarbonImmutable} properti, bulan (Y-m), awal bulan */
    private function period(Request $request): array
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? (string) $request->query('bulan') : today()->format('Y-m');

        return [$this->selectedPropertyId($request), $month, CarbonImmutable::parse($month.'-01')];
    }

    public function index(Request $request): Response
    {
        [$propertyId, $month, $start] = $this->period($request);

        $current = $this->summarize($start, $propertyId);
        $previous = $this->summarize($start->subMonth(), $propertyId);

        $invoices = Invoice::where('owner_id', auth()->id())->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->whereBetween('due_date', [$start, $start->endOfMonth()])->get();

        $occupancy = $this->occupancy($start, $propertyId);
        $prevOccupancy = $this->occupancy($start->subMonth(), $propertyId);

        return Inertia::render('owner/reports', [
            'filters' => ['properti' => $propertyId, 'bulan' => $month],
            'properties' => $this->propertyOptions(),
            'monthLabel' => $start->translatedFormat('F Y'),
            'summary' => [
                'income' => $current['income'],
                'expense' => $current['expense'],
                'net' => $current['income'] - $current['expense'],
                'occupancy' => $occupancy['average'],
                'prev_occupancy' => $prevOccupancy['average'],
                'occupied_rooms' => $occupancy['end']['occupied'] ?? 0,
                'total_rooms' => $occupancy['end']['total'] ?? 0,
                'occupancy_as_of' => $occupancy['end']['date'] ?? null,
                'prev_income' => $previous['income'],
                'prev_expense' => $previous['expense'],
                'prev_net' => $previous['income'] - $previous['expense'],
            ],
            'occupancyDays' => $occupancy['days'],
            'incomeByProperty' => $current['byProperty'],
            'incomeByChannel' => $current['byChannel'],
            'expenseByCategory' => $current['expenseByCategory'],
            'invoiceStatus' => collect(InvoiceStatus::cases())->map(fn ($s) => [
                'label' => $s->label(), 'tone' => $s->tone(),
                'count' => $invoices->where('status', $s)->count(),
                'amount' => (int) $invoices->where('status', $s)->sum('total_amount'),
            ])->push([
                'label' => 'Terlambat', 'tone' => 'danger',
                'count' => $invoices->filter->isOverdue()->count(),
                'amount' => (int) $invoices->filter->isOverdue()->sum('total_amount'),
            ]),
        ]);
    }

    /** Ekspor Excel laporan bulanan (PRD OWN-REP-01 KP3): ringkasan + rincian pemasukan, pengeluaran, tagihan. */
    public function export(Request $request): StreamedResponse
    {
        [$propertyId, $month, $start] = $this->period($request);
        $end = $start->endOfMonth()->endOfDay();
        $owner = auth()->id();
        $property = $propertyId ? collect($this->propertyOptions())->firstWhere('id', $propertyId)['name'] ?? null : null;

        $payments = Payment::with(['invoice.property', 'invoice.room', 'invoice.tenant'])->where('owner_id', $owner)->where('status', 'berhasil')
            ->whereBetween('paid_at', [$start, $end])
            ->when($propertyId, fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('property_id', $propertyId)))
            ->orderBy('paid_at')->get();

        $expenses = Expense::with('property')->where('owner_id', $owner)->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->whereBetween('spent_on', [$start, $start->endOfMonth()])->orderBy('spent_on')->get();

        $invoices = Invoice::with(['property', 'room', 'tenant'])->where('owner_id', $owner)->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->whereBetween('due_date', [$start, $start->endOfMonth()])->orderBy('due_date')->get();

        $income = (int) $payments->sum('amount');
        $expense = (int) $expenses->sum('amount');
        $occupancy = $this->occupancy($start, $propertyId);

        return Spreadsheet::download("laporan-seatap-{$month}.xlsx", [
            'Ringkasan' => [
                'headers' => ['Laporan bulanan Seatap', ''],
                'rows' => [
                    ['Bulan', $start->translatedFormat('F Y')],
                    ['Properti', $property ?? 'Semua properti'],
                    ['Pemasukan (Rp)', $income],
                    ['Pengeluaran (Rp)', $expense],
                    ['Laba bersih (Rp)', $income - $expense],
                    ['Pemasukan online (Rp)', (int) $payments->where('channel', 'online')->sum('amount')],
                    ['Pemasukan manual (Rp)', (int) $payments->where('channel', 'manual')->sum('amount')],
                    ['Rata-rata okupansi (%)', $occupancy['average']],
                    ['Kamar terisi di akhir periode', $occupancy['end'] ? "{$occupancy['end']['occupied']} dari {$occupancy['end']['total']}" : null],
                    ['Tagihan jatuh tempo bulan ini', $invoices->count()],
                    ['Tagihan lunas', $invoices->where('status', InvoiceStatus::Lunas)->count()],
                    ['Tagihan terlambat', $invoices->filter->isOverdue()->count()],
                    ['Dibuat', now()->translatedFormat('j F Y H:i')],
                ],
                'formats' => [1 => Spreadsheet::MONEY],
            ],
            'Pemasukan' => [
                'headers' => ['Tanggal bayar', 'Nomor tagihan', 'Properti', 'Kamar', 'Penghuni', 'Periode', 'Cara bayar', 'Metode', 'Nominal (Rp)'],
                'rows' => $payments->map(fn (Payment $p) => [
                    $p->paid_at, $p->invoice->number, $p->invoice->property->name, $p->invoice->room->number, $p->invoice->tenant->name,
                    $p->invoice->periodLabel(), $p->channel === 'manual' ? 'Manual' : 'Online', $p->method, $p->amount,
                ]),
                'formats' => [8 => Spreadsheet::MONEY],
            ],
            'Pengeluaran' => [
                'headers' => ['Tanggal', 'Properti', 'Kategori', 'Keterangan', 'Nominal (Rp)'],
                'rows' => $expenses->map(fn (Expense $e) => [$e->spent_on, $e->property->name, $e->category->label(), $e->description, $e->amount]),
                'formats' => [4 => Spreadsheet::MONEY],
            ],
            'Okupansi' => [
                'headers' => ['Tanggal', 'Kamar terisi', 'Kamar bisa disewa', 'Okupansi (%)'],
                'rows' => array_map(fn ($d) => [CarbonImmutable::parse($d['date']), $d['occupied'], $d['rentable'], $d['pct']], $occupancy['days']),
            ],
            'Tagihan' => [
                'headers' => ['Nomor', 'Properti', 'Kamar', 'Penghuni', 'Jenis', 'Periode', 'Jatuh tempo', 'Total (Rp)', 'Status', 'Tanggal lunas'],
                'rows' => $invoices->map(fn (Invoice $i) => [
                    $i->number, $i->property->name, $i->room->number, $i->tenant->name, $i->type->label(), $i->periodLabel(),
                    $i->due_date, $i->total_amount, $i->isOverdue() ? 'Terlambat' : $i->status->label(), $i->paid_at,
                ]),
                'formats' => [7 => Spreadsheet::MONEY],
            ],
        ]);
    }

    /**
     * Okupansi bulanan (PRD OWN-REP-01: rata-rata % kamar terisi pada bulan itu + kamar terisi di akhir bulan).
     *
     * Sumber: snapshot harian `occupancy_snapshots` (23.55 WIB). Hari ini memakai hitungan langsung karena snapshotnya
     * belum dibuat. Persentase = terisi ÷ (total − maintenance); kamar maintenance tidak bisa disewakan.
     *
     * @return array{average: ?int, days: list<array{date: string, occupied: int, rentable: int, pct: int}>, end: array{date: string, occupied: int, total: int}|null}
     */
    private function occupancy(CarbonImmutable $start, ?string $propertyId): array
    {
        $end = $start->endOfMonth()->min(today());
        $propertyIds = Property::where('owner_id', auth()->id())->when($propertyId, fn ($q) => $q->whereKey($propertyId))->pluck('id');

        if ($end->lt($start) || $propertyIds->isEmpty()) {
            return ['average' => null, 'days' => [], 'end' => null];
        }

        $rows = DB::table('occupancy_snapshots')->whereIn('property_id', $propertyIds)
            ->whereBetween('snapshot_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('snapshot_date, sum(total_rooms) as total, sum(occupied_rooms) as occupied, sum(maintenance_rooms) as maintenance')
            ->groupBy('snapshot_date')->orderBy('snapshot_date')->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->snapshot_date, 0, 10) => ['total' => (int) $r->total, 'occupied' => (int) $r->occupied, 'maintenance' => (int) $r->maintenance]]);

        if ($end->isToday()) {
            $live = Room::whereIn('property_id', $propertyIds)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
            $rows[$end->toDateString()] = [
                'total' => (int) $live->sum(),
                'occupied' => (int) ($live[RoomStatus::Terisi->value] ?? 0),
                'maintenance' => (int) ($live[RoomStatus::Maintenance->value] ?? 0),
            ];
        }

        $days = $rows->sortKeys()->map(function (array $r, string $date) {
            $rentable = max(0, $r['total'] - $r['maintenance']);

            return ['date' => $date, 'occupied' => $r['occupied'], 'rentable' => $rentable, 'pct' => $rentable ? (int) round($r['occupied'] / $rentable * 100) : 0];
        })->values();

        $last = $days->last();

        return [
            'average' => $days->isEmpty() ? null : (int) round($days->avg('pct')),
            'days' => array_values($days->all()),
            'end' => $last ? ['date' => $last['date'], 'occupied' => $last['occupied'], 'total' => (int) $rows[$last['date']]['total']] : null,
        ];
    }

    /** @return array{income: int, expense: int, byProperty: Collection<int, array{label: string, amount: int}>, byChannel: array<int, array{label: string, amount: int}>, expenseByCategory: Collection<int, array{label: string, amount: int}>} */
    private function summarize(CarbonImmutable $start, ?string $propertyId): array
    {
        $payments = Payment::with('invoice.property')->where('owner_id', auth()->id())->where('status', 'berhasil')
            ->whereBetween('paid_at', [$start, $start->endOfMonth()->endOfDay()])
            ->when($propertyId, fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('property_id', $propertyId)))->get();

        $expenses = Expense::where('owner_id', auth()->id())->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->whereBetween('spent_on', [$start, $start->endOfMonth()])->get();

        return [
            'income' => (int) $payments->sum('amount'),
            'expense' => (int) $expenses->sum('amount'),
            'byProperty' => $payments->groupBy(fn ($p) => $p->invoice->property->name)->map(fn ($g, $name) => ['label' => (string) $name, 'amount' => (int) $g->sum('amount')])->values(),
            'byChannel' => [
                ['label' => 'Online', 'amount' => (int) $payments->where('channel', 'online')->sum('amount')],
                ['label' => 'Manual', 'amount' => (int) $payments->where('channel', 'manual')->sum('amount')],
            ],
            'expenseByCategory' => $expenses->groupBy(fn ($e) => $e->category->label())->map(fn ($g, $label) => ['label' => (string) $label, 'amount' => (int) $g->sum('amount')])->sortByDesc('amount')->values(),
        ];
    }
}
