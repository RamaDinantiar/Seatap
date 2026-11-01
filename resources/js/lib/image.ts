/**
 * `srcset` WebP untuk gambar di `public/images` (TRD 11 & 14: WebP, lebar 320/768/1280/1920).
 * Varian ada di sebelah file aslinya: dibuat `php artisan seatap:image-variants` untuk `public/images`, dan otomatis
 * saat foto diunggah (`app/Actions/Media/PropertyPhotos.php`, disk lokal `/storage/...` atau Cloudflare R2).
 */
const WIDTHS = [320, 768, 1280, 1920];

export function srcSet(src: string | null | undefined): string | undefined {
    if (!src || !/(^\/images\/|\/storage\/|\/properties\/).+\.(jpe?g|png)$/i.test(src)) {
        return undefined;
    }

    return WIDTHS.map((w) => `${src.replace(/\.(jpe?g|png)$/i, `-${w}.webp`)} ${w}w`).join(', ');
}

/** Atribut gambar responsif. `sizes` = lebar tampil gambar di layar, contoh `(min-width: 768px) 33vw, 100vw`. */
export function responsive(src: string | null | undefined, sizes: string) {
    const set = srcSet(src);

    return { src: src ?? undefined, srcSet: set, sizes: set ? sizes : undefined };
}
