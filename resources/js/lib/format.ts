/** Format uang & tanggal sesuai UI/UX Brief 3.3. */

const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** Rp1.450.000 */
export function rupiah(value: number | null | undefined): string {
    return 'Rp' + Math.round(value ?? 0).toLocaleString('id-ID');
}

/** Rp21,6 jt — ringkasan di kartu. */
export function rupiahShort(value: number): string {
    if (Math.abs(value) >= 1_000_000_000) {
        return 'Rp' + (value / 1_000_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
    }

    if (Math.abs(value) >= 1_000_000) {
        return 'Rp' + (value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    }

    if (Math.abs(value) >= 1_000) {
        return 'Rp' + Math.round(value / 1_000).toLocaleString('id-ID') + ' rb';
    }

    return rupiah(value);
}

/** 1,4 jt — label penanda peta. */
export function priceMarker(value: number): string {
    return (value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
}

function toDate(value: string | Date): Date {
    if (value instanceof Date) {
        return value;
    }

    // Tanggal tanpa jam diperlakukan sebagai tanggal lokal.
    return /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(value + 'T00:00:00') : new Date(value);
}

/** 5 Nov 2026 */
export function date(value: string | Date | null | undefined): string {
    if (!value) {
        return '–';
    }

    const d = toDate(value);

    return `${d.getDate()} ${MONTHS_SHORT[d.getMonth()]} ${d.getFullYear()}`;
}

/** 05/11/2026 — tabel padat. */
export function dateCompact(value: string | null | undefined): string {
    if (!value) {
        return '–';
    }

    const d = toDate(value);

    return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear()}`;
}

/** 09.00 WIB */
export function time(value: string): string {
    const d = toDate(value);

    return `${String(d.getHours()).padStart(2, '0')}.${String(d.getMinutes()).padStart(2, '0')} WIB`;
}

export function dateTime(value: string | null | undefined): string {
    return value ? `${date(value)}, ${time(value)}` : '–';
}

/** "2 hari lalu" */
export function relative(value: string): string {
    const diff = Date.now() - toDate(value).getTime();
    const minutes = Math.round(diff / 60000);

    if (minutes < 1) {
        return 'baru saja';
    }

    if (minutes < 60) {
        return `${minutes} menit lalu`;
    }

    const hours = Math.round(minutes / 60);

    if (hours < 24) {
        return `${hours} jam lalu`;
    }

    const days = Math.round(hours / 24);

    return days < 30 ? `${days} hari lalu` : date(value);
}

/** "tersisa 52 jam" */
export function remaining(value: string): string {
    const hours = Math.round((toDate(value).getTime() - Date.now()) / 3600000);

    if (hours <= 0) {
        return 'waktu habis';
    }

    return hours < 24 ? `tersisa ${hours} jam` : `tersisa ${Math.floor(hours / 24)} hari ${hours % 24} jam`;
}

export function cycleLabel(months: number): string {
    return months === 12 ? 'Tahunan' : months === 1 ? 'Bulanan' : `${months} bulan`;
}

export const PAYMENT_METHOD_LABEL: Record<string, string> = {
    QRIS: 'QRIS',
    VA_BCA: 'VA BCA',
    VA_BNI: 'VA BNI',
    VA_BRI: 'VA BRI',
    VA_MANDIRI: 'VA Mandiri',
    OVO: 'OVO',
    DANA: 'DANA',
    SHOPEEPAY: 'ShopeePay',
    MANUAL: 'Manual',
};

export function methodLabel(method: string | null | undefined): string {
    return method ? (PAYMENT_METHOD_LABEL[method] ?? method) : '–';
}

/** Parse "1.450.000" → 1450000 */
export function parseMoney(value: string): number {
    return Number(value.replace(/\D/g, '')) || 0;
}
