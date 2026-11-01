<?php

namespace App\Support;

use RuntimeException;

/**
 * Varian WebP responsif dari satu gambar JPG/PNG (TRD 11: WebP, lebar 320, 768, 1280, 1920 px).
 *
 * Disimpan di sebelah aslinya sebagai `nama-{lebar}.webp`. Gambar tidak pernah diperbesar: varian yang lebih lebar
 * dari aslinya disimpan selebar aslinya, sehingga setiap lebar di `srcset` selalu punya file.
 * Pasangannya di frontend: `resources/js/lib/image.ts`.
 */
class ImageVariants
{
    public const WIDTHS = [320, 768, 1280, 1920];

    public const QUALITY = 78;

    /** @return int jumlah file varian yang ditulis */
    public static function generate(string $path, bool $force = false): int
    {
        $info = getimagesize($path);

        if (! $info) {
            throw new RuntimeException("Bukan gambar: {$path}");
        }

        [$width, $height] = $info;
        $source = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG => imagecreatefrompng($path),
            IMAGETYPE_WEBP => imagecreatefromwebp($path),
            default => throw new RuntimeException("Format tidak didukung: {$path}"),
        };

        if ($source === false || $width < 1 || $height < 1) {
            throw new RuntimeException("Gambar tidak bisa dibaca: {$path}");
        }

        $written = 0;

        foreach (self::WIDTHS as $target) {
            $out = (string) preg_replace('/\.(jpe?g|png)$/i', "-{$target}.webp", $path);

            if (! $force && is_file($out) && filemtime($out) >= filemtime($path)) {
                continue;
            }

            $w = max(1, min($target, $width));
            $h = max(1, (int) round($height * $w / $width));
            $canvas = imagecreatetruecolor($w, $h);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);
            imagewebp($canvas, $out, self::QUALITY);
            imagedestroy($canvas);
            $written++;
        }

        imagedestroy($source);

        return $written;
    }
}
