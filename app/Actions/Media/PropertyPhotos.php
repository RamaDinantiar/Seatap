<?php

namespace App\Actions\Media;

use App\Models\Property;
use App\Models\PropertyPhoto;
use App\Support\CleanImage;
use App\Support\ImageVariants;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Unggah dan hapus foto properti (PRD OWN-PROP-01 KP1, TRD 11).
 *
 * Setiap foto di-encode ulang dengan GD: metadata EXIF (termasuk lokasi GPS) hilang, orientasi kamera HP
 * diterapkan, lebar maksimal 1920 px. Disimpan sebagai JPEG + varian WebP 320/768/1280/1920 di disk media.
 */
class PropertyPhotos
{
    public const MAX_PHOTOS = 20;

    public const MAX_WIDTH = 1920;

    public function store(Property $property, UploadedFile $file): PropertyPhoto
    {
        if ($property->photos()->count() >= self::MAX_PHOTOS) {
            throw ValidationException::withMessages(['photos' => 'Maksimal '.self::MAX_PHOTOS.' foto per properti.']);
        }

        $image = CleanImage::fromUpload($file, self::MAX_WIDTH, 'photos');
        $tmpDir = storage_path('app/tmp/'.Str::ulid());
        @mkdir($tmpDir, 0755, true);
        $name = (string) Str::ulid();
        $local = "{$tmpDir}/{$name}.jpg";

        try {
            imagejpeg($image, $local, 82);
            imagedestroy($image);
            ImageVariants::generate($local);

            $disk = Storage::disk(config('filesystems.media'));
            $dir = "properties/{$property->id}";

            foreach (glob("{$tmpDir}/{$name}*") ?: [] as $path) {
                $disk->put("{$dir}/".basename($path), (string) file_get_contents($path), 'public');
            }
        } finally {
            array_map('unlink', glob("{$tmpDir}/*") ?: []);
            @rmdir($tmpDir);
        }

        return $property->photos()->create([
            'path' => "{$dir}/{$name}.jpg",
            'sort_order' => (int) $property->photos()->max('sort_order') + 1,
        ]);
    }

    public function delete(PropertyPhoto $photo): void
    {
        if (! str_starts_with($photo->path, '/') && ! str_starts_with($photo->path, 'http')) {
            $base = preg_replace('/\.jpg$/', '', $photo->path);
            Storage::disk(config('filesystems.media'))->delete([
                $photo->path,
                ...array_map(fn ($w) => "{$base}-{$w}.webp", ImageVariants::WIDTHS),
            ]);
        }

        $photo->delete();
    }

    /** Jadikan foto sampul (urutan pertama); urutan foto lain bergeser. */
    public function makeCover(PropertyPhoto $photo): void
    {
        DB::transaction(function () use ($photo) {
            $others = PropertyPhoto::where('property_id', $photo->property_id)->whereKeyNot($photo->id)->orderBy('sort_order')->get();
            $photo->update(['sort_order' => 0]);
            $others->values()->each(fn ($p, $i) => $p->update(['sort_order' => $i + 1]));
        });
    }
}
