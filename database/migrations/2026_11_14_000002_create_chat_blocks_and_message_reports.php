<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moderasi chat oleh pemilik kos:
 * - chat_blocks: pemilik menolak pesan baru dari satu penyewa (berlaku untuk semua kosnya).
 * - message_reports: pemilik melaporkan pesan ke admin Seatap, lengkap dengan cuplikan percakapan sebagai bukti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_blocks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('blocked_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['owner_id', 'blocked_user_id']);
        });

        Schema::create('message_reports', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('reported_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('message_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 20);
            $table->text('note')->nullable();
            // Cuplikan percakapan saat dilaporkan: tetap ada walau pesan aslinya kemudian dihapus.
            $table->json('context')->nullable();
            $table->string('status', 20)->default('baru');
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->unique(['reporter_id', 'message_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reports');
        Schema::dropIfExists('chat_blocks');
    }
};
