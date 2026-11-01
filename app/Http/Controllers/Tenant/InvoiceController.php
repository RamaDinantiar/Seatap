<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Billing\StartInvoicePayment;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class InvoiceController extends TenantController
{
    public function index(Request $request): Response
    {
        $tab = $request->query('tab', 'perlu');
        $query = Invoice::with(['room', 'property'])->where('tenant_id', auth()->id());

        $query = match ($tab) {
            'lunas' => $query->where('status', 'lunas'),
            'semua' => $query,
            default => $query->unpaid(),
        };

        return Inertia::render('tenant/invoices', [
            'tab' => $tab,
            'invoices' => $query->orderByDesc('due_date')->get()->map(fn ($i) => Present::invoice($i)),
        ]);
    }

    public function show(Invoice $invoice): Response
    {
        $this->ensureOwn($invoice);
        $invoice->load(['items', 'payments', 'room', 'property']);

        return Inertia::render('tenant/invoice-show', ['invoice' => Present::invoice($invoice)]);
    }

    public function pay(Invoice $invoice, StartInvoicePayment $start): HttpResponse
    {
        $this->ensureOwn($invoice);
        abort_unless($invoice->isPayable(), 422);

        return Inertia::location($start->handle($invoice)->checkout_url);
    }

    public function history(): Response
    {
        $payments = Payment::with('invoice.room', 'invoice.property')
            ->whereHas('invoice', fn ($q) => $q->where('tenant_id', auth()->id()))
            ->whereIn('status', [PaymentStatus::Berhasil, PaymentStatus::Gagal])
            ->latest('paid_at')->latest()->get()
            ->map(fn (Payment $p) => [
                'id' => $p->id,
                'invoice_id' => $p->invoice_id,
                'invoice_number' => $p->invoice->number,
                'period' => $p->invoice->periodLabel(),
                'method' => $p->method,
                'channel' => $p->channel,
                'amount' => $p->amount,
                'status' => Present::status($p->status),
                'at' => ($p->paid_at ?? $p->created_at)->toIso8601String(),
            ]);

        return Inertia::render('tenant/history', ['payments' => $payments]);
    }
}
