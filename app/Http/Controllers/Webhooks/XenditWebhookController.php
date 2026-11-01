<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\Payments\OwnerPaymentAccount;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessXenditInvoiceEvent;
use App\Models\OwnerProfile;
use App\Models\PaymentWebhookEvent;
use App\Payments\Xendit\XenditException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Webhook Xendit: invoice (TRD 7.5) dan status sub-akun xenPlatform (TRD 7.2). */
class XenditWebhookController extends Controller
{
    /** POST /webhooks/xendit/invoice: verifikasi token, simpan event sekali, proses di antrean. */
    public function invoice(Request $request): JsonResponse
    {
        if (! $this->tokenValid($request)) {
            return response()->json(['message' => 'Token tidak valid.'], 401);
        }

        $payload = $request->validate([
            'id' => ['required', 'string', 'max:64'],
            'external_id' => ['required', 'string', 'max:64'],
            'status' => ['required', 'string', 'max:20'],
        ]) + $request->all();

        try {
            // Savepoint agar event duplikat tidak membatalkan transaksi yang sedang berjalan (PostgreSQL).
            $event = DB::transaction(fn () => PaymentWebhookEvent::create([
                'provider' => 'xendit',
                'event_key' => $payload['id'].':'.strtoupper($payload['status']),
                'payload' => $payload,
            ]));
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Event sudah diterima.']);
        }

        ProcessXenditInvoiceEvent::dispatch($event->id);

        return response()->json(['message' => 'Diterima.']);
    }

    /**
     * POST /webhooks/xendit/account: status sub-akun berubah. Isi payload tidak dipercaya;
     * status selalu diambil ulang dari API Xendit.
     */
    public function account(Request $request, OwnerPaymentAccount $accounts): JsonResponse
    {
        if (! $this->tokenValid($request)) {
            return response()->json(['message' => 'Token tidak valid.'], 401);
        }

        $id = (string) ($request->input('data.id') ?? $request->input('data.user_id') ?? $request->input('user_id') ?? $request->input('id') ?? '');
        $profile = $id !== '' ? OwnerProfile::where('xendit_sub_account_id', $id)->first() : null;

        if ($profile) {
            try {
                $accounts->sync($profile);
            } catch (XenditException) {
                // Job SyncSubAccountStatus tiap jam akan mencoba lagi.
            }
        }

        return response()->json(['message' => 'Diterima.']);
    }

    private function tokenValid(Request $request): bool
    {
        $expected = (string) config('services.xendit.callback_token');

        return $expected !== '' && hash_equals($expected, (string) $request->header('x-callback-token'));
    }
}
