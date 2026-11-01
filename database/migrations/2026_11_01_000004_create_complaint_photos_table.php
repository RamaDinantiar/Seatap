<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Foto kerusakan pada keluhan (PRD CMP-01 KP1) dan pada tanggapan pemilik (CMP-02 KP2). Disimpan di disk privat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_photos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('complaint_update_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['complaint_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_photos');
    }
};
