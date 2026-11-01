<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Integritas tagihan & pembayaran (Implementation Plan 6.1, TRD 7.5 & 8):
 * - satu tagihan per (penghunian, awal periode) agar job tagihan aman dijalankan ulang;
 * - log event webhook unik per (provider, event_key) agar event ganda tidak diproses ulang;
 * - riwayat perubahan tarif penghunian (Backend Schema: tenancy_rate_changes);
 * - penghunian yang tumpang tindih di satu kamar ditolak oleh database.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->unique(['tenancy_id', 'period_start'], 'invoices_tenancy_period_unique');
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('event_key', 120);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_key']);
        });

        Schema::create('tenancy_rate_changes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenancy_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('rent_amount');
            $table->bigInteger('cycle_amount');
            $table->date('effective_from');
            $table->foreignUlid('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['tenancy_id', 'effective_from']);
        });

        $this->overlapGuard('up');
    }

    public function down(): void
    {
        $this->overlapGuard('down');
        Schema::dropIfExists('tenancy_rate_changes');
        Schema::dropIfExists('payment_webhook_events');
        Schema::table('invoices', fn (Blueprint $table) => $table->dropUnique('invoices_tenancy_period_unique'));
    }

    /** Rentang [start_date, end_date] penghunian non-berakhir tidak boleh beririsan di kamar yang sama. */
    private function overlapGuard(string $direction): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            if ($direction === 'up') {
                DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
                DB::statement("ALTER TABLE tenancies ADD CONSTRAINT tenancies_no_overlap EXCLUDE USING gist (room_id WITH =, daterange(start_date, COALESCE(end_date, 'infinity'::date), '[]') WITH &&) WHERE (status <> 'berakhir')");
            } else {
                DB::statement('ALTER TABLE tenancies DROP CONSTRAINT IF EXISTS tenancies_no_overlap');
            }

            return;
        }

        if ($driver === 'sqlite') {
            $condition = <<<'SQL'
                EXISTS (
                    SELECT 1 FROM tenancies t
                    WHERE t.room_id = NEW.room_id AND t.id <> NEW.id AND t.status <> 'berakhir' AND NEW.status <> 'berakhir'
                      AND t.start_date <= COALESCE(NEW.end_date, '9999-12-31')
                      AND NEW.start_date <= COALESCE(t.end_date, '9999-12-31')
                )
            SQL;

            foreach (['insert' => 'INSERT', 'update' => 'UPDATE'] as $name => $event) {
                DB::statement("DROP TRIGGER IF EXISTS tenancies_no_overlap_{$name}");

                if ($direction === 'up') {
                    DB::statement("CREATE TRIGGER tenancies_no_overlap_{$name} BEFORE {$event} ON tenancies WHEN {$condition} BEGIN SELECT RAISE(ABORT, 'tenancies_no_overlap'); END");
                }
            }
        }
    }
};
