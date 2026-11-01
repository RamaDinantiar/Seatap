<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman akun, dashboard, admin, link bayar & undangan tidak boleh muncul di hasil pencarian Google. */
class NoindexPrivatePages
{
    public const PRIVATE_PATHS = ['akun', 'akun/*', 'pemilik', 'pemilik/*', 'admin', 'admin/*', 'bayar/*', 'undangan/*', 'keluhan-foto/*', 'simulasi-bayar/*', 'atur-ulang-kata-sandi/*', 'konfirmasi-kata-sandi', 'livewire/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is(...self::PRIVATE_PATHS)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
