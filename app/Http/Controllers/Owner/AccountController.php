<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Privacy\DeleteAccount;
use App\Http\Controllers\Account\DataPrivacyController;
use Inertia\Inertia;
use Inertia\Response;

/** Akun pemilik: data akun dan hak atas data pribadi (unduh data, hapus akun). */
class AccountController extends OwnerController
{
    public function show(DeleteAccount $delete): Response
    {
        $user = auth()->user();

        return Inertia::render('owner/account', [
            'account' => ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'joined' => $user->created_at?->toDateString()],
            'privacy' => DataPrivacyController::panel($delete),
        ]);
    }
}
