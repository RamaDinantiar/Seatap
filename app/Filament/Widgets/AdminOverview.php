<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\PaymentWebhookEvents\PaymentWebhookEventResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Payment;
use App\Models\Property;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/** Hal yang perlu ditindaklanjuti Admin Platform hari ini. */
class AdminOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -1;

    protected function getStats(): array
    {
        $waiting = Property::where('status', PropertyStatus::MenungguVerifikasi);
        $oldest = (clone $waiting)->min('submitted_at');
        $review = Payment::where('status', PaymentStatus::PerluDitinjau)->count();
        $stuck = PaymentWebhookEventResource::stuckEvents()->count();

        return [
            Stat::make('Properti menunggu verifikasi', $waiting->count())
                ->description($oldest ? 'Terlama diajukan '.now()->parse($oldest)->diffForHumans() : 'Tidak ada antrean')
                ->color($oldest ? 'warning' : 'success')
                ->url(PropertyResource::getUrl('index')),
            Stat::make('Pembayaran perlu ditinjau', $review)
                ->description('Nominal dari penyedia tidak cocok')
                ->color($review ? 'danger' : 'success')
                ->url(PaymentResource::getUrl('index')),
            Stat::make('Webhook belum diproses', $stuck)
                ->description('Lebih dari 10 menit')
                ->color($stuck ? 'danger' : 'success')
                ->url(PaymentWebhookEventResource::getUrl('index')),
            Stat::make('Pengguna diblokir', User::where('status', 'diblokir')->count())
                ->url(UserResource::getUrl('index')),
            // Job antrean yang gagal permanen (notifikasi, webhook). Kirim ulang: php artisan queue:retry all.
            Stat::make('Job antrean gagal', $failedJobs = DB::table('failed_jobs')->count())
                ->description($failedJobs ? 'Periksa log, lalu jalankan queue:retry' : 'Tidak ada')
                ->color($failedJobs ? 'danger' : 'success'),
        ];
    }
}
