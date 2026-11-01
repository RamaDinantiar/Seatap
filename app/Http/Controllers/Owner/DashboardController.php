<?php

namespace App\Http\Controllers\Owner;

use App\Enums\ApplicationStatus;
use App\Enums\ComplaintStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Complaint;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\Tenancy;
use App\Support\Present;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends OwnerController
{
    public function index(Request $request): Response
    {
        $ownerId = auth()->user()->id;
        $propertyId = $this->selectedPropertyId($request);
        $months = $request->integer('bulan', 6) === 12 ? 12 : 6;
        $scope = fn ($q) => $q->where('owner_id', $ownerId)->when($propertyId, fn ($q) => $q->where('property_id', $propertyId));

        $rooms = Room::whereHas('property', fn ($q) => $q->where('owner_id', $ownerId))
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $unpaid = Invoice::where($scope)->unpaid()->get(['id', 'total_amount', 'due_date', 'status']);
        $overdue = $unpaid->filter(fn ($i) => $i->due_date->lt(today()));

        $complaints = Complaint::where($scope)->whereIn('status', [ComplaintStatus::Menunggu, ComplaintStatus::Diproses])->get(['status']);

        // Grafik pemasukan vs pengeluaran: pemasukan diakui pada tanggal bayar (PRD aturan 8).
        $start = CarbonImmutable::today()->startOfMonth()->subMonths($months - 1);
        $income = Payment::where('owner_id', $ownerId)->where('status', 'berhasil')->where('paid_at', '>=', $start)
            ->when($propertyId, fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('property_id', $propertyId)))
            ->get(['amount', 'paid_at'])->groupBy(fn ($p) => $p->paid_at->format('Y-m'))->map->sum('amount');
        $expense = Expense::where($scope)->where('spent_on', '>=', $start)->get(['amount', 'spent_on'])
            ->groupBy(fn ($e) => $e->spent_on->format('Y-m'))->map->sum('amount');
        $chart = collect(range(0, $months - 1))->map(function ($i) use ($start, $income, $expense) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');

            return ['key' => $key, 'label' => $month->translatedFormat('M'), 'full_label' => $month->translatedFormat('F Y'),
                'income' => (int) ($income[$key] ?? 0), 'expense' => (int) ($expense[$key] ?? 0)];
        });

        return Inertia::render('owner/dashboard', [
            'filters' => ['properti' => $propertyId, 'bulan' => $months],
            'properties' => $this->propertyOptions(),
            'hasProperty' => Property::where('owner_id', $ownerId)->exists(),
            'onboarding' => $this->onboarding($ownerId),
            'stats' => [
                'rooms_total' => (int) $rooms->sum(),
                'rooms_occupied' => (int) ($rooms[RoomStatus::Terisi->value] ?? 0),
                'rooms_available' => (int) ($rooms[RoomStatus::Tersedia->value] ?? 0),
                'rooms_reserved' => (int) ($rooms[RoomStatus::Dipesan->value] ?? 0),
                'rooms_maintenance' => (int) ($rooms[RoomStatus::Maintenance->value] ?? 0),
                'tenants_active' => Tenancy::where($scope)->where('status', TenancyStatus::Aktif)->count(),
                'invoices_pending_count' => $unpaid->count(),
                'invoices_pending_amount' => (int) $unpaid->sum('total_amount'),
                'invoices_overdue_count' => $overdue->count(),
                'complaints_active' => $complaints->count(),
                'complaints_waiting' => $complaints->where('status', ComplaintStatus::Menunggu)->count(),
            ],
            'chart' => $chart,
            'actions' => $this->actions($ownerId, $propertyId),
            'recentInvoices' => Invoice::with(['tenant', 'room', 'property'])->where($scope)->latest('issue_date')->latest()->limit(5)->get()
                ->map(fn ($i) => Present::invoice($i)),
        ]);
    }

    /**
     * Daftar "Perlu tindakan" maksimal 6 item (UI/UX Brief 6.1).
     *
     * @return list<array{kind: string, text: string, cta: string, href: string, invoice_id?: string}>
     */
    private function actions(string $ownerId, ?string $propertyId): array
    {
        $scope = fn ($q) => $q->where('owner_id', $ownerId)->when($propertyId, fn ($q) => $q->where('property_id', $propertyId));

        $applications = RentalApplication::with(['applicant', 'roomType', 'property'])->where($scope)->where('status', ApplicationStatus::Diajukan)->latest()->limit(3)->get()
            ->map(fn ($a) => ['kind' => 'application', 'text' => "{$a->applicant->name} mengajukan sewa {$a->roomType->name} · {$a->property->name}", 'cta' => 'Tinjau', 'href' => route('owner.applications.index')])->all();

        $overdueInvoices = Invoice::with('room')->where($scope)->unpaid()->where('due_date', '<', today())->orderBy('due_date')->limit(3)->get()
            ->map(fn ($i) => ['kind' => 'invoice', 'text' => sprintf('Tagihan Kamar %s terlambat %d hari · Rp%s', $i->room->number, $i->due_date->diffInDays(today()), number_format($i->total_amount, 0, ',', '.')), 'cta' => 'Kirim ulang link', 'href' => route('owner.invoices.index', ['terlambat' => 1]), 'invoice_id' => $i->id])->all();

        $waitingComplaints = Complaint::with('room')->where($scope)->where('status', ComplaintStatus::Menunggu)->latest()->limit(2)->get()
            ->map(fn ($c) => ['kind' => 'complaint', 'text' => "Keluhan: {$c->title} · Kamar {$c->room->number}", 'cta' => 'Tanggapi', 'href' => route('owner.complaints.index')])->all();

        $endingTenancies = Tenancy::with('room')->where($scope)->where('status', TenancyStatus::Aktif)->whereNotNull('end_date')
            ->whereBetween('end_date', [today(), today()->addDays(30)])->limit(2)->get()
            ->map(fn ($t) => ['kind' => 'tenancy', 'text' => "Sewa Kamar {$t->room->number} berakhir {$t->end_date->translatedFormat('j M')}", 'cta' => 'Lihat', 'href' => route('owner.tenants.show', $t)])->all();

        $items = array_merge($applications, $overdueInvoices, $waitingComplaints, $endingTenancies);

        return array_slice($items, 0, 6);
    }

    /** @return list<array{label: string, done: bool, href: string}>|null */
    private function onboarding(string $ownerId): ?array
    {
        $properties = Property::where('owner_id', $ownerId);
        $steps = [
            ['label' => 'Tambah properti', 'done' => (clone $properties)->exists(), 'href' => route('owner.properties.create')],
            ['label' => 'Tambah tipe kamar', 'done' => (clone $properties)->whereHas('roomTypes')->exists(), 'href' => route('owner.properties.index')],
            ['label' => 'Tambah kamar', 'done' => (clone $properties)->whereHas('rooms')->exists(), 'href' => route('owner.rooms.index')],
            ['label' => 'Tambah penghuni', 'done' => Tenancy::where('owner_id', $ownerId)->exists(), 'href' => route('owner.tenants.index')],
            ['label' => 'Aktifkan pembayaran online', 'done' => auth()->user()->ownerProfile?->kyc_status === 'aktif', 'href' => route('owner.payments.settings')],
            ['label' => 'Ajukan verifikasi', 'done' => (clone $properties)->whereIn('status', ['menunggu_verifikasi', 'aktif'])->exists(), 'href' => route('owner.properties.index')],
        ];

        return collect($steps)->every('done') ? null : $steps;
    }
}
