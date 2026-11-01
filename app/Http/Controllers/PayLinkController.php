<?php

namespace App\Http\Controllers;

use App\Actions\Billing\MarkInvoicePaid;
use App\Actions\Billing\StartInvoicePayment;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Halaman bayar tanpa login, hanya data minimum (PRD PAY-02). */
class PayLinkController extends Controller
{
    public function show(string $token): HttpResponse
    {
        $invoice = $this->findInvoice($token);
        $valid = $invoice && $invoice->isPayable() && $invoice->pay_token_expires_at->isFuture();

        $response = Inertia::render('pay/show', [
            'valid' => $valid,
            'token' => $token,
            'lastStatus' => $invoice ? Present::status($invoice->status) : null,
            'invoice' => $valid ? [
                'number' => $invoice->number,
                'first_name' => $invoice->tenant->firstName(),
                'property' => $invoice->property->name,
                'room' => $invoice->room->number,
                'period' => $invoice->periodLabel(),
                'items' => $invoice->items->map(fn ($i) => ['description' => $i->description, 'amount' => $i->amount]),
                'total' => $invoice->total_amount,
                'due_date' => $invoice->due_date->toDateString(),
                'payable_until' => $invoice->payable_until?->toIso8601String(),
                'status' => Present::status($invoice->status),
                'is_overdue' => $invoice->isOverdue(),
            ] : null,
        ])->toResponse(request());
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    public function pay(string $token, StartInvoicePayment $start): HttpResponse
    {
        $invoice = $this->findInvoice($token);
        abort_unless($invoice && $invoice->isPayable() && $invoice->pay_token_expires_at->isFuture(), 404);

        $payment = $start->handle($invoice);

        return Inertia::location($payment->checkout_url);
    }

    public function done(string $token): Response
    {
        $invoice = $this->findInvoice($token) ?? abort(404);
        $payment = $invoice->payments()->first();

        return Inertia::render('pay/done', [
            'token' => $token,
            'paid' => $invoice->status === InvoiceStatus::Lunas,
            'invoice' => [
                'number' => $invoice->number,
                'period' => $invoice->periodLabel(),
                'total' => $invoice->total_amount,
                'paid_at' => $invoice->paid_at?->toIso8601String(),
                'method' => $payment?->method,
            ],
        ]);
    }

    /** Dipakai halaman selesai untuk polling status (TRD 7.3, tiap 3 detik). */
    public function status(string $token): JsonResponse
    {
        $invoice = $this->findInvoice($token) ?? abort(404);

        return response()->json(['status' => $invoice->status->value]);
    }

    public function simulate(Payment $payment): Response
    {
        abort_unless($payment->provider === 'simulasi', 404);
        $invoice = $payment->invoice;

        return Inertia::render('pay/simulate', [
            'paymentId' => $payment->id,
            'status' => $payment->status->value,
            'amount' => $payment->amount,
            'description' => sprintf('%s · Kamar %s · %s', $invoice->property->name, $invoice->room->number, $invoice->periodLabel()),
            'token' => $invoice->pay_token,
        ]);
    }

    /** Pengganti webhook Xendit PAID saat simulasi. */
    public function simulateConfirm(Request $request, Payment $payment, MarkInvoicePaid $markPaid): RedirectResponse
    {
        abort_unless($payment->provider === 'simulasi', 404);
        $data = $request->validate(['method' => ['required', 'in:QRIS,VA_BCA,VA_BNI,VA_BRI,VA_MANDIRI,OVO,DANA,SHOPEEPAY'], 'outcome' => ['required', 'in:berhasil,gagal']]);

        if ($payment->status === PaymentStatus::Pending) {
            if ($data['outcome'] === 'berhasil') {
                $markPaid->fromPayment($payment, $data['method']);
            } else {
                $payment->update(['status' => PaymentStatus::Gagal, 'method' => $data['method'], 'failure_reason' => 'Ditolak penyedia (simulasi)']);
                $payment->invoice->update(['status' => InvoiceStatus::Gagal]);
            }
        }

        return redirect()->route('pay.done', $payment->invoice->pay_token);
    }

    private function findInvoice(string $token): ?Invoice
    {
        return Invoice::with(['tenant', 'property', 'room', 'items'])->where('pay_token', $token)->first();
    }
}
