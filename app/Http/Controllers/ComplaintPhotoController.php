<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Models\ComplaintPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /keluhan-foto/{photo} (signed, 10 menit): buka foto keluhan dari disk privat.
 * Selain tanda tangan URL, akses dicek ulang: hanya penghuni pelapor, pemilik properti, dan admin.
 */
class ComplaintPhotoController extends Controller
{
    public function show(Request $request, ComplaintPhoto $photo): Response
    {
        $user = $request->user();
        $complaint = $photo->complaint;

        abort_unless($user && (
            $user->id === $complaint->tenant_id
            || $user->id === $complaint->owner_id
            || $user->account_type === AccountType::Admin
        ), 404);

        $diskName = (string) config('filesystems.media_private');
        $disk = Storage::disk($diskName);
        abort_unless($disk->exists($photo->path), 404);

        // R2/S3: alihkan ke URL sementara dari penyimpanan agar file tidak lewat server aplikasi.
        if (config("filesystems.disks.{$diskName}.driver") === 's3') {
            return redirect()->away($disk->temporaryUrl($photo->path, now()->addMinutes(10)));
        }

        return $disk->response($photo->path, null, [
            'Cache-Control' => 'private, max-age=600',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
