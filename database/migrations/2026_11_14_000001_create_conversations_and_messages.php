<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chat di dalam Seatap antara pencari kos/penghuni dan pemilik kos.
 * Satu percakapan per (kos, penyewa). Berbeda dari pengajuan sewa: chat hanya untuk bertanya, tidak menahan kamar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('property_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('tenant_last_read_at')->nullable();
            $table->timestamp('owner_last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'tenant_id']);
            $table->index(['owner_id', 'last_message_at']);
            $table->index(['tenant_id', 'last_message_at']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
