<?php

namespace App\Http\Middleware;

use App\Enums\ApplicationStatus;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\RentalApplication;
use App\Support\Chat;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * SSR hanya untuk halaman publik (TRD 4.1). Dashboard pemilik & akun penyewa dirender di browser:
     * butuh login (tidak diindeks mesin pencari) dan layout-nya dimuat lazy.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = ['pemilik', 'pemilik/*', 'akun', 'akun/*', 'mulai'];

    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'first_name' => $user->firstName(),
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'account_type' => $user->account_type->value,
                    'home_url' => $user->homeRoute(),
                ] : null,
            ],
            // Angka badge sidebar pemilik (UI/UX Brief 5).
            'ownerBadges' => fn () => $user?->isOwner() ? [
                'applications' => RentalApplication::where('owner_id', $user->id)->where('status', ApplicationStatus::Diajukan)->count(),
                'complaints' => Complaint::where('owner_id', $user->id)->where('status', ComplaintStatus::Menunggu)->count(),
                'messages' => Chat::unreadTotal($user),
            ] : null,
            // Lonceng notifikasi pemilik: 8 terbaru + jumlah belum dibaca (PRD 7.13 kolom "Di aplikasi").
            'notifications' => fn () => $user?->isOwner() ? [
                'unread' => $user->unreadNotifications()->count(),
                'items' => $user->notifications()->latest()->limit(8)->get()->map(fn ($n) => [
                    'id' => $n->id,
                    'kind' => $n->data['kind'] ?? 'info',
                    'title' => $n->data['title'] ?? '',
                    'body' => $n->data['body'] ?? '',
                    'read' => $n->read_at !== null,
                    'created_at' => $n->created_at?->toIso8601String(),
                ])->all(),
            ] : null,
            // Pesan chat yang belum dibaca penyewa (titik di menu Pesan).
            'unreadMessages' => fn () => $user?->isTenant() ? Chat::unreadTotal($user) : 0,
            'isOccupant' => fn () => $user?->isTenant() ? $user->tenancies()->whereIn('status', ['aktif', 'akan_datang'])->exists() : false,
            'toast' => fn () => $request->session()->get('toast'),
            // Identitas penyelenggara untuk footer & dokumen legal (PP 80/2019 Pasal 13).
            'company' => [
                'legal_name' => config('seatap.company.legal_name'),
                'address' => config('seatap.company.address'),
                'email' => config('seatap.company.email'),
                'whatsapp' => config('seatap.company.whatsapp'),
                'pse_number' => config('seatap.company.pse_number'),
            ],
        ];
    }
}
