<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Kalender periode tagihan (Implementation Plan 6.1 · Tagihan).
 *
 * Awal periode selalu jatuh pada `billing_day`, dipangkas ke hari terakhir bulan bila bulannya lebih pendek.
 * Periode berikutnya dihitung dari bulan periode sekarang + siklus, lalu tanggalnya dikembalikan ke `billing_day`,
 * sehingga mulai 31 Jan → 28/29 Feb → 31 Mar (tidak "tergelincir" menjadi 28 Mar).
 */
class BillingCalendar
{
    /** Awal periode setelah `$periodStart`. */
    public static function nextStart(CarbonInterface $periodStart, int $billingDay, int $cycleMonths): CarbonImmutable
    {
        $month = CarbonImmutable::parse($periodStart)->startOfMonth()->addMonthsNoOverflow($cycleMonths);

        return $month->setDay(min($billingDay, $month->daysInMonth));
    }

    /** Hari terakhir periode yang dimulai `$periodStart`. */
    public static function periodEnd(CarbonInterface $periodStart, int $billingDay, int $cycleMonths): CarbonImmutable
    {
        return self::nextStart($periodStart, $billingDay, $cycleMonths)->subDay();
    }

    /** Awal periode yang memuat `$date`, dihitung dari periode pertama `$anchor`. Sebelum `$anchor` → `$anchor`. */
    public static function periodContaining(CarbonInterface $anchor, int $billingDay, int $cycleMonths, CarbonInterface $date): CarbonImmutable
    {
        $start = CarbonImmutable::parse($anchor)->startOfDay();

        while (($next = self::nextStart($start, $billingDay, $cycleMonths))->lte($date)) {
            $start = $next;
        }

        return $start;
    }

    /** Awal periode pertama yang jatuh pada atau setelah `$date`. */
    public static function firstStartOnOrAfter(CarbonInterface $anchor, int $billingDay, int $cycleMonths, CarbonInterface $date): CarbonImmutable
    {
        $start = self::periodContaining($anchor, $billingDay, $cycleMonths, $date);

        return $start->lt($date) ? self::nextStart($start, $billingDay, $cycleMonths) : $start;
    }

    /**
     * `$count` awal periode berurutan mulai `$from`.
     *
     * @return list<CarbonImmutable>
     */
    public static function starts(CarbonInterface $from, int $billingDay, int $cycleMonths, int $count): array
    {
        $starts = [CarbonImmutable::parse($from)->startOfDay()];

        while (count($starts) < $count) {
            $starts[] = self::nextStart(end($starts), $billingDay, $cycleMonths);
        }

        return $starts;
    }
}
