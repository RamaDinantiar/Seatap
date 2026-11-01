<?php

namespace App\Actions\Media;

use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use App\Support\CleanImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto keluhan (PRD CMP-01 KP1, CMP-02 KP2): maks. 3 foto per kiriman, masing-masing maks. 5 MB.
 * Dibersihkan seperti foto properti (tanpa EXIF/GPS, orientasi benar, lebar ≤ 1600 px) lalu disimpan di disk privat.
 */
class ComplaintPhotos
{
    public const MAX_PER_SUBMISSION = 3;

    public const MAX_WIDTH = 1600;

    /**
     * Aturan validasi untuk field `photos` di form.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PER_SUBMISSION],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'photos.max' => 'Maksimal '.self::MAX_PER_SUBMISSION.' foto.',
            'photos.*.image' => 'File harus berupa foto.',
            'photos.*.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }

    /** @param  array<int, UploadedFile>  $files */
    public function store(Complaint $complaint, array $files, ?ComplaintUpdate $update = null): void
    {
        $disk = Storage::disk(config('filesystems.media_private'));
        $order = (int) $complaint->photos()->max('sort_order');

        foreach (array_values($files) as $file) {
            $image = CleanImage::fromUpload($file, self::MAX_WIDTH, 'photos');

            ob_start();
            imagejpeg($image, null, 80);
            $jpeg = (string) ob_get_clean();
            imagedestroy($image);

            $path = "complaints/{$complaint->id}/".Str::ulid().'.jpg';
            $disk->put($path, $jpeg, 'private');

            $complaint->photos()->create([
                'complaint_update_id' => $update?->id,
                'path' => $path,
                'sort_order' => ++$order,
            ]);
        }
    }
}
