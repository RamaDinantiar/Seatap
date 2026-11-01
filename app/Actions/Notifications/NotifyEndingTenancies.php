<?php

namespace App\Actions\Notifications;

use App\Enums\TenancyStatus;
use App\Models\Tenancy;
use App\Notifications\OwnerAlerts;
use App\Notifications\WhatsAppOutbox;

/** Beri tahu penghuni dan pemilik bahwa masa sewa berakhir 30 dan 7 hari lagi, pukul 08.00 WIB (TRD 8, PRD 7.13). */
class NotifyEndingTenancies
{
    public const DAYS_BEFORE = [30, 7];

    public function __construct(private WhatsAppOutbox $outbox, private OwnerAlerts $alerts) {}

    /** @return int jumlah pemberitahuan baru */
    public function handle(): int
    {
        $queued = 0;

        foreach (self::DAYS_BEFORE as $days) {
            Tenancy::query()
                ->with(['tenant', 'room', 'property'])
                ->where('status', '!=', TenancyStatus::Berakhir)
                // Pindah kamar juga mengisi end_date, tetapi penghuninya tidak benar-benar keluar.
                ->where(fn ($q) => $q->whereNull('end_reason')->orWhere('end_reason', '!=', 'pindah_kamar'))
                ->whereDate('end_date', today()->addDays($days))
                ->each(function (Tenancy $tenancy) use ($days, &$queued) {
                    $queued += (int) $this->outbox->queue(
                        $tenancy->tenant,
                        'sewa_akan_berakhir',
                        [$tenancy->room->number, $tenancy->property->name, $tenancy->end_date->translatedFormat('j M Y')],
                        $tenancy,
                        "tenancy:{$tenancy->id}:end-{$days}",
                    );
                    $this->alerts->tenancyEnding($tenancy, $days);
                });
        }

        return $queued;
    }
}
