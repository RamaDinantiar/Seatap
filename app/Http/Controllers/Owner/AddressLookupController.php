<?php

namespace App\Http\Controllers\Owner;

use App\Support\AddressGeocoder;
use App\Support\GoogleMapsLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Bantuan formulir tambah properti: baca tautan Google Maps dan cari titik awal pin dari teks alamat. */
class AddressLookupController extends OwnerController
{
    /** Titik dari tautan Google Maps yang ditempel pemilik. */
    public function fromLink(Request $request): JsonResponse
    {
        $data = $request->validate(['url' => ['required', 'string', 'max:1000']], ['url.required' => 'Tempel tautan Google Maps terlebih dahulu.']);

        $point = GoogleMapsLink::resolve($data['url']);

        if (! $point) {
            return response()->json(['message' => 'Tautan ini tidak dikenali. Buka lokasi kos di Google Maps, pilih Bagikan, lalu salin tautannya.'], 422);
        }

        return response()->json($point);
    }

    /** Titik awal pin dari teks alamat (OpenStreetMap). Pemilik tetap menggeser pin ke bangunan yang benar. */
    public function locate(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:5', 'max:300']]);

        return response()->json(AddressGeocoder::locate($data['q']));
    }
}
