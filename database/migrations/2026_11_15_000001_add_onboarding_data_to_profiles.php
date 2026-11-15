<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendaftaran multi-langkah:
 * - pencari kos menyimpan preferensi pencarian (lokasi tujuan, anggaran, tipe, durasi, tanggal mulai, fasilitas);
 * - pemilik kos menyimpan kota dan perkiraan jumlah properti (nama usaha sudah ada di `business_name`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            $table->json('preferences')->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
        });

        Schema::table('owner_profiles', function (Blueprint $table) {
            $table->string('city', 80)->nullable();
            $table->string('expected_properties', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', fn (Blueprint $table) => $table->dropColumn(['preferences', 'onboarding_completed_at']));
        Schema::table('owner_profiles', fn (Blueprint $table) => $table->dropColumn(['city', 'expected_properties']));
    }
};
