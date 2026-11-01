<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin Platform (PRD 7.14, TRD 5): 2FA TOTP untuk akun admin (Backend Schema: users.two_factor_*),
 * dan waktu pengajuan verifikasi properti agar antrean admin urut dari yang paling lama menunggu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->string('blocked_reason', 255)->nullable();
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn('submitted_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'blocked_reason']));
    }
};
