<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alamat kos yang dipilih pemilik dari Google Maps. Hanya place ID yang disimpan permanen (diizinkan Google);
 * koordinat tetap titik yang dikonfirmasi pemilik di peta Seatap (`lat`/`lng`), bukan koordinat kembalian Google.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('google_place_id', 255)->nullable()->index();
            $table->string('google_maps_url', 1000)->nullable();
            $table->timestamp('address_confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn(['google_place_id', 'google_maps_url', 'address_confirmed_at']));
    }
};
