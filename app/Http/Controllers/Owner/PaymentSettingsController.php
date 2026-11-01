<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Payments\OwnerPaymentAccount;
use App\Payments\Xendit\XenditException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Status & onboarding sub-akun pembayaran xenPlatform (PRD PAY-03, TRD 7.2, UI/UX Brief 6.10). */
class PaymentSettingsController extends OwnerController
{
    public function show(): Response
    {
        $profile = auth()->user()->ownerProfile()->firstOrCreate();

        return Inertia::render('owner/payment-settings', [
            'kycStatus' => $profile->kyc_status,
            'subAccountId' => $profile->xendit_sub_account_id,
            'methods' => $profile->enabled_payment_methods ?? [],
            'mode' => OwnerPaymentAccount::mode(),
            'email' => auth()->user()->email,
        ]);
    }

    public function activate(OwnerPaymentAccount $accounts): RedirectResponse
    {
        $profile = $accounts->activate(auth()->user());

        return back()->with('toast', ['type' => 'success', 'message' => $profile->kyc_status === 'aktif'
            ? 'Pembayaran online aktif.'
            : 'Sub-akun dibuat. Cek email dari Xendit untuk melanjutkan verifikasi.']);
    }

    public function refresh(OwnerPaymentAccount $accounts): RedirectResponse
    {
        $profile = auth()->user()->ownerProfile()->firstOrCreate();

        try {
            $accounts->sync($profile);
        } catch (XenditException) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Xendit sedang tidak dapat dihubungi. Coba lagi nanti.']);
        }

        return back()->with('toast', ['type' => 'success', 'message' => 'Status diperbarui.']);
    }
}
