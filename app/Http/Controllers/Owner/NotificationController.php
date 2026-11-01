<?php

namespace App\Http\Controllers\Owner;

use Illuminate\Http\RedirectResponse;

/** Notifikasi di aplikasi untuk pemilik (ikon lonceng). */
class NotificationController extends OwnerController
{
    /** Buka notifikasi: tandai dibaca lalu menuju halaman terkait. */
    public function open(string $id): RedirectResponse
    {
        $notification = auth()->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();
        $url = (string) ($notification->data['url'] ?? route('owner.dashboard'));

        // Hanya tautan internal: bandingkan host persis ("seatap.id.situs-lain.com" juga diawali "https://seatap.id").
        $internal = parse_url($url, PHP_URL_HOST) === parse_url(url('/'), PHP_URL_HOST) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);

        return $internal ? redirect()->to($url) : redirect()->route('owner.dashboard');
    }

    public function readAll(): RedirectResponse
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
