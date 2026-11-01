/** Cermin `App\Support\BillingCalendar` untuk pratinjau di form. Tanggal dalam format YYYY-MM-DD. */

function parts(value: string): [number, number, number] {
    const [y, m, d] = value.split('-').map(Number);

    return [y, m - 1, d];
}

function format(y: number, m: number, d: number): string {
    return `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
}

/** Awal periode setelah `periodStart`; tanggal dipangkas ke akhir bulan bila bulannya lebih pendek. */
export function nextStart(periodStart: string, billingDay: number, cycleMonths: number): string {
    const [y, m] = parts(periodStart);
    const month = new Date(y, m + cycleMonths, 1);
    const days = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();

    return format(month.getFullYear(), month.getMonth(), Math.min(billingDay, days));
}

export function periodEnd(periodStart: string, billingDay: number, cycleMonths: number): string {
    const [y, m, d] = parts(nextStart(periodStart, billingDay, cycleMonths));
    const end = new Date(y, m, d - 1);

    return format(end.getFullYear(), end.getMonth(), end.getDate());
}

/** Periode tagihan pertama yang bisa dipilih untuk penghuni manual: periode berjalan + dua sesudahnya (PRD OWN-TEN-01 KP2). */
export function firstPeriodOptions(start: string, cycleMonths: number, today: string): string[] {
    const billingDay = parts(start)[2];
    let current = start;

    for (let next = nextStart(current, billingDay, cycleMonths); next <= today; next = nextStart(current, billingDay, cycleMonths)) {
        current = next;
    }

    const options = [current];

    while (options.length < 3) {
        options.push(nextStart(options[options.length - 1], billingDay, cycleMonths));
    }

    return options;
}
