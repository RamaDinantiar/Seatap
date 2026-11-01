import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}

/** URL unduhan dengan filter halaman yang sedang aktif (nilai kosong dibuang). */
export function withQuery(path: string, params: Record<string, string | number | boolean | null | undefined>): string {
    const query = new URLSearchParams();

    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== undefined && value !== '' && value !== false) {
            query.set(key, value === true ? '1' : String(value));
        }
    }

    const qs = query.toString();

    return qs ? `${path}?${qs}` : path;
}
