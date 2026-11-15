<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RegisterResponse implements RegisterResponseContract
{
    public function toResponse($request): Response
    {
        // Langkah 1 selesai: lanjut ke langkah berikutnya. Tujuan semula (intended) dipakai saat onboarding selesai.
        return redirect()->route('onboarding')
            ->with('toast', ['type' => 'success', 'message' => 'Akun Anda sudah dibuat. Lengkapi beberapa data agar Seatap bisa membantu lebih tepat.']);
    }
}
