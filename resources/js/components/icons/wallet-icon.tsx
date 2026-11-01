import type { SVGProps } from 'react';

/** Ikon dompet kartu "Bayar via QRIS" — digambar ulang sebagai vektor dari gambar bitmap di Figma. */
export function WalletIcon(props: SVGProps<SVGSVGElement>) {
    return (
        <svg viewBox="3.5 3.5 17 17" fill="none" stroke="currentColor" strokeWidth={1} strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" {...props}>
            <path d="M4.76 10.4V9.55A2.6 2.6 0 0 1 7.36 6.95H9.7" />
            <path d="M16.1 6.95H16.6A2.6 2.6 0 0 1 19.2 9.55V10.4" />
            <path d="M6.8 8.65 12.6 5.55C13.6 5 14.9 5.2 15.55 6.35L11.1 8.65" />
            <path d="M15.55 6.35 16.9 8.65" />
            <path d="M6.9 8.65H17.1A2.1 2.1 0 0 1 19.2 10.75V16.8A2.1 2.1 0 0 1 17.1 18.9H6.86A2.1 2.1 0 0 1 4.76 16.8V10.75A2.1 2.1 0 0 1 6.9 8.65Z" />
            <path d="M19.2 11.85H16.72A1.875 1.875 0 0 0 16.72 15.6H19.2" />
            <circle cx="16.62" cy="13.72" r="0.62" />
        </svg>
    );
}
