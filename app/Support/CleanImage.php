<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Pembersihan foto unggahan pengguna (TRD 11): dipakai foto properti dan foto keluhan. */
class CleanImage
{
    /**
     * Baca JPG/PNG/WebP lalu kembalikan kanvas RGB bersih: orientasi kamera diterapkan, lebar dibatasi,
     * dan karena hasilnya di-encode ulang, semua metadata EXIF (termasuk lokasi GPS) hilang.
     */
    /** Batas memori selama memproses satu foto. Foto HP 12–50 MP butuh 48–200 MB per salinan di GD. */
    private const MEMORY_LIMIT = '512M';

    /** Foto di atas batas ini ditolak sebelum dibuka (mencegah file kecil berukuran piksel raksasa menghabiskan memori). */
    private const MAX_PIXELS = 50_000_000;

    public static function fromUpload(UploadedFile $file, int $maxWidth, string $errorKey): \GdImage
    {
        $path = $file->getRealPath();
        $info = $path ? @getimagesize($path) : false;
        $type = $info ? $info[2] : null;
        $unreadable = "Foto {$file->getClientOriginalName()} tidak bisa dibaca. Gunakan JPG, PNG, atau WebP.";

        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$errorKey => $info ? "Foto {$file->getClientOriginalName()} terlalu besar (maks. 50 megapiksel)." : $unreadable]);
        }

        $previousLimit = ini_get('memory_limit');
        if (self::bytes((string) $previousLimit) < self::bytes(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }

        try {
            $image = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                IMAGETYPE_WEBP => @imagecreatefromwebp($path),
                default => false,
            };

            if (! $image) {
                throw ValidationException::withMessages([$errorKey => $unreadable]);
            }

            // Foto HP menyimpan arah kamera di EXIF; terapkan sebelum EXIF dibuang.
            $orientation = 1;
            if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($path);
                $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            }
            $quarterTurn = in_array($orientation, [6, 8], true);

            // Perkecil dulu, baru putar: memutar foto penuh membuat salinan berukuran sama besar.
            // Untuk putaran 90°, tinggi foto sekarang akan menjadi lebarnya nanti.
            $finalWidth = $quarterTurn ? imagesy($image) : imagesx($image);
            if ($finalWidth > $maxWidth) {
                $ratio = $maxWidth / $finalWidth;
                $scaled = imagescale($image, max(1, (int) round(imagesx($image) * $ratio)), max(1, (int) round(imagesy($image) * $ratio)));

                if ($scaled) {
                    imagedestroy($image);
                    $image = $scaled;
                }
            }

            $rotated = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => null,
            };

            if ($rotated) {
                imagedestroy($image);
                $image = $rotated;
            }

            // PNG transparan → latar putih, karena hasilnya JPEG.
            $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
            imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            imagedestroy($image);

            return $canvas;
        } finally {
            ini_set('memory_limit', (string) $previousLimit);
        }
    }

    private static function bytes(string $limit): int
    {
        if ($limit === '-1') {
            return PHP_INT_MAX;
        }

        $value = (int) $limit;

        return match (strtolower(substr($limit, -1))) {
            'g' => $value * 1024 ** 3,
            'm' => $value * 1024 ** 2,
            'k' => $value * 1024,
            default => $value,
        };
    }
}
