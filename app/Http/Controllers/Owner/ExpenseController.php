<?php

namespace App\Http\Controllers\Owner;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends OwnerController
{
    public function index(Request $request): Response
    {
        $propertyId = $this->selectedPropertyId($request);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? $request->query('bulan') : today()->format('Y-m');
        $start = CarbonImmutable::parse($month.'-01');
        $category = $request->query('kategori');

        $expenses = Expense::with('property')->where('owner_id', auth()->id())
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->whereBetween('spent_on', [$start, $start->endOfMonth()])
            ->orderByDesc('spent_on')->get();

        return Inertia::render('owner/expenses', [
            'filters' => ['properti' => $propertyId, 'bulan' => $month, 'kategori' => $category],
            'properties' => $this->propertyOptions(),
            'categories' => ExpenseCategory::options(),
            'total' => (int) $expenses->sum('amount'),
            'byCategory' => collect(ExpenseCategory::cases())->map(fn ($c) => [
                'value' => $c->value, 'label' => $c->label(), 'amount' => (int) $expenses->where('category', $c)->sum('amount'),
            ])->filter(fn ($c) => $c['amount'] > 0)->sortByDesc('amount')->values(),
            'expenses' => $expenses->map(fn (Expense $e) => [
                'id' => $e->id,
                'date' => $e->spent_on->toDateString(),
                'category' => $e->category->label(),
                'description' => $e->description,
                'property' => $e->property->name,
                'amount' => $e->amount,
                'has_receipt' => (bool) $e->receipt_path,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->boolean('copy_last_month')) {
            return $this->copyLastMonth($request);
        }

        $data = $request->validate([
            'property_id' => ['required', Rule::exists('properties', 'id')->where('owner_id', auth()->id())],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'amount' => ['required', 'integer', 'min:1000'],
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [], ['property_id' => 'properti', 'category' => 'kategori', 'amount' => 'nominal', 'spent_on' => 'tanggal']);

        Expense::create([...$data, 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengeluaran dicatat.']);
    }

    /** Salin pengeluaran rutin dari bulan lalu (PRD OWN-EXP-01 KP2). */
    private function copyLastMonth(Request $request): RedirectResponse
    {
        $month = CarbonImmutable::parse(($request->input('bulan') ?? today()->format('Y-m')).'-01');
        $previous = Expense::where('owner_id', auth()->id())
            ->whereBetween('spent_on', [$month->subMonth(), $month->subMonth()->endOfMonth()])
            ->whereIn('category', ['listrik', 'air', 'internet', 'kebersihan', 'keamanan'])->get();

        foreach ($previous as $expense) {
            Expense::create([
                ...$expense->only(['owner_id', 'property_id', 'category', 'amount', 'description']),
                'spent_on' => $month->addDays(min($expense->spent_on->day, $month->daysInMonth) - 1)->min(today()),
                'created_by' => auth()->id(),
            ]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => "{$previous->count()} pengeluaran rutin disalin dari bulan lalu."]);
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $this->ensureOwn($expense);
        $expense->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengeluaran dihapus.']);
    }
}
