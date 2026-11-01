<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RegisterResponse implements RegisterResponseContract
{
    public function toResponse($request): Response
    {
        return redirect()->intended($request->user()->homeRoute())
            ->with('toast', ['type' => 'success', 'message' => 'Akun Anda sudah dibuat. Selamat datang di Seatap!']);
    }
}
