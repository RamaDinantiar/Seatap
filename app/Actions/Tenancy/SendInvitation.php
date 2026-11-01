<?php

namespace App\Actions\Tenancy;

use App\Models\Invitation;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Buat atau perbarui undangan aktivasi akun penghuni dan kembalikan link-nya (PRD AUTH-04 KP1 & KP4).
 * Setiap pengiriman menerbitkan token baru (link lama tidak berlaku lagi) yang berlaku 7 hari.
 */
class SendInvitation
{
    public const VALID_DAYS = 7;

    public function handle(Tenancy $tenancy, User $inviter): string
    {
        $token = Str::random(48);
        $invitation = Invitation::where('tenancy_id', $tenancy->id)->whereNull('accepted_at')->first();

        $attributes = [
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::VALID_DAYS),
            'last_sent_at' => now(),
        ];

        if ($invitation) {
            $invitation->update([...$attributes, 'send_count' => $invitation->send_count + 1]);
        } else {
            Invitation::create([...$attributes, 'invited_by' => $inviter->id, 'user_id' => $tenancy->tenant_id, 'tenancy_id' => $tenancy->id]);
        }

        $url = route('invitation.show', $token);

        // Template WhatsApp `undangan_penghuni` belum tersambung ke BSP; pemilik membagikan link secara manual.
        Log::info('Undangan penghuni dibuat', ['tenancy_id' => $tenancy->id, 'phone' => $tenancy->tenant->phone]);

        return $url;
    }
}
