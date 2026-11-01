<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log notifikasi (Backend Schema 4.10) sekaligus antrean keluar WhatsApp: selama BSP belum tersambung,
 * pesan tercatat berstatus `antre`. `dedupe_key` membuat job pengingat aman dijalankan ulang.
 * Snapshot okupansi harian per properti (Backend Schema 4.9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20);
            $table->string('template', 60);
            $table->string('destination', 120)->nullable();
            $table->string('related_type', 60)->nullable();
            $table->string('related_id', 26)->nullable();
            $table->string('dedupe_key', 120)->nullable()->unique();
            $table->json('params')->nullable();
            $table->string('provider_message_id', 128)->nullable()->unique();
            $table->string('status', 20)->default('antre');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['related_type', 'related_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('occupancy_snapshots', function (Blueprint $table) {
            $table->foreignUlid('property_id')->constrained()->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->integer('total_rooms');
            $table->integer('available_rooms');
            $table->integer('reserved_rooms');
            $table->integer('occupied_rooms');
            $table->integer('maintenance_rooms');
            $table->primary(['property_id', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupancy_snapshots');
        Schema::dropIfExists('notification_logs');
    }
};
