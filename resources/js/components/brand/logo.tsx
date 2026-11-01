import { cn } from '@/lib/utils';

/** Simbol Seatap dari Figma: monogram S dengan dua celah paralel di setiap bidang. */
export function LogoSymbol({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 55 78" className={cn('h-8 w-auto', className)} aria-hidden="true" fill="currentColor">
            <path d="M54.9182 26.8864L42.0591 0.939004L32.7147 28.0136H54.2086C54.7936 28.0136 55.1759 27.4064 54.9182 26.8864Z" />
            <path d="M0.0826143 51.209L12.9376 76.9983L22.2821 50.0802H0.791357C0.205619 50.0802 -0.176604 50.689 0.0826143 51.209Z" />
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M40.8697 0C41.8276 0 42.5461 0.9484 42.0671 2.37089L28.7681 40.2259C28.7018 40.4146 28.522 40.541 28.3201 40.541H1.49759C0.958147 40.541 0.577249 40.0178 0.747838 39.5111L13.8701 0.535067C13.9777 0.215552 14.2797 1.89887e-05 14.6199 0H40.8697ZM4.71148 37.459H14.0503L25.7839 2.84498H16.6844L4.71148 37.459ZM29.1363 2.84498L17.1634 37.459H26.5022L38.2358 2.84498H29.1363Z"
            />
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M14.1269 78C13.1691 78 12.4508 77.0517 12.9297 75.6293L26.2287 37.7743C26.295 37.5855 26.4747 37.459 26.6765 37.459H53.4992C54.0386 37.459 54.4195 37.9823 54.249 38.4889L41.1267 77.4651C41.0191 77.7846 40.7169 78 40.3768 78H14.1269ZM50.2855 40.5412H40.9465L29.2131 75.155H38.3124L50.2855 40.5412ZM25.8604 75.155L37.8334 40.5412H28.4945L16.761 75.155H25.8604Z"
            />
        </svg>
    );
}

/**
 * Simbol + logotype "SeaTap". Varian terang untuk latar Charcoal/foto (UI/UX Brief 3.1).
 * `animated`: perpindahan terang/gelap memudar halus (navbar saat digulir). Wordmark memakai satu
 * berkas SVG gelap yang dibalik warnanya lewat filter, sehingga transisinya mulus tanpa tukar gambar.
 */
export function Logo({ className, light = false, symbolOnly = false, animated = false }: { className?: string; light?: boolean; symbolOnly?: boolean; animated?: boolean }) {
    const motion = animated && 'duration-[600ms] ease-[cubic-bezier(0.65,0,0.35,1)]';

    return (
        <span
            className={cn('inline-flex items-center gap-2', light ? 'text-smoke' : 'text-charcoal', animated && 'transition-colors', motion, className)}
            role="img"
            aria-label="Seatap"
        >
            <LogoSymbol className="h-[38px]" />
            {!symbolOnly && (
                // Kotak SVG wordmark ikut memuat ekor huruf "p", jadi badan hurufnya ada di 78% atas.
                // Geser turun 11% agar tengah huruf kapital sejajar dengan tengah simbol, seperti di Figma.
                <img
                    src={animated ? '/images/brand/wordmark.svg' : light ? '/images/brand/wordmark-light.svg' : '/images/brand/wordmark.svg'}
                    alt=""
                    className={cn(
                        'h-[21px] w-auto translate-y-[11%]',
                        animated && 'transition-[filter]',
                        motion,
                        // #252525 → #fafafa
                        animated && light && 'brightness-0 invert-[0.98]',
                    )}
                />
            )}
        </span>
    );
}
