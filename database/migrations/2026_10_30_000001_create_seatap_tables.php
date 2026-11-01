<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel domain Seatap. Mengikuti docs/05-Backend-Schema.md.
 * Catatan: enum disimpan sebagai string dan divalidasi lewat PHP Enum agar
 * berjalan di SQLite (lokal) maupun PostgreSQL (produksi). Kolom geografi
 * disimpan sebagai lat/lng; versi PostGIS ditambahkan saat pindah ke PostgreSQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_profiles', function (Blueprint $table) {
            $table->foreignUlid('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('business_name', 120)->nullable();
            $table->string('xendit_sub_account_id', 64)->nullable()->unique();
            $table->string('kyc_status', 30)->default('belum_dibuat');
            $table->timestamp('kyc_updated_at')->nullable();
            $table->json('enabled_payment_methods')->nullable();
            $table->boolean('whatsapp_contact_enabled')->default(false);
            $table->string('whatsapp_contact_phone', 20)->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_profiles', function (Blueprint $table) {
            $table->foreignUlid('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('gender', 20)->nullable();
            $table->text('birth_date')->nullable();
            $table->string('occupation', 20)->nullable();
            $table->string('institution', 120)->nullable();
            $table->text('emergency_contact_name')->nullable();
            $table->text('emergency_contact_phone')->nullable();
            $table->string('emergency_contact_relation', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('type', 20);
            $table->string('name', 120);
            $table->string('short_name', 40);
            $table->string('slug', 140)->unique();
            $table->string('city', 80);
            $table->string('province', 80);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->integer('default_radius_m')->default(3000);
            $table->json('aliases')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 10);
            $table->string('name', 60);
            $table->string('icon', 40);
            $table->boolean('is_filterable')->default(true);
            $table->smallInteger('sort_order')->default(0);
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('owner_id')->constrained('users');
            $table->string('name', 120);
            $table->string('slug', 160)->unique();
            $table->string('gender_type', 10);
            $table->boolean('is_exclusive')->default(false);
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->string('address_line');
            $table->string('street_name', 120)->nullable();
            $table->string('village', 80)->nullable();
            $table->string('district', 80);
            $table->string('city', 80);
            $table->string('province', 80);
            $table->string('postal_code', 10)->nullable();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('public_lat', 10, 7);
            $table->decimal('public_lng', 10, 7);
            $table->string('timezone', 40)->default('Asia/Jakarta');
            $table->string('status', 30)->default('draf');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->bigInteger('deposit_amount')->default(0);
            $table->json('allowed_billing_cycles');
            $table->string('billing_day_mode', 20)->default('tanggal_mulai');
            $table->smallInteger('fixed_billing_day')->nullable();
            $table->smallInteger('grace_days')->default(0);
            $table->boolean('reminders_enabled')->default(true);
            $table->smallInteger('first_invoice_hold_hours')->default(24);
            $table->timestamps();
            $table->softDeletes();
            $table->index('owner_id');
            $table->index(['status', 'gender_type']);
        });

        Schema::create('property_photos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('property_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption', 160)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('facility_property', function (Blueprint $table) {
            $table->foreignUlid('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->primary(['property_id', 'facility_id']);
        });

        Schema::create('room_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->text('description')->nullable();
            $table->decimal('size_m2', 5, 1)->nullable();
            $table->bigInteger('monthly_price');
            $table->bigInteger('yearly_price')->nullable();
            $table->integer('available_count')->default(0);
            $table->integer('total_count')->default(0);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['property_id', 'monthly_price']);
        });

        Schema::create('facility_room_type', function (Blueprint $table) {
            $table->foreignUlid('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->primary(['room_type_id', 'facility_id']);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('property_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('room_type_id')->constrained();
            $table->string('number', 20);
            $table->smallInteger('floor')->nullable();
            $table->string('status', 20)->default('tersedia');
            $table->bigInteger('price_override')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['property_id', 'number']);
            $table->index(['room_type_id', 'status']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('property_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'property_id']);
        });

        Schema::create('tenancies', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('owner_id')->constrained('users');
            $table->foreignUlid('property_id')->constrained();
            $table->foreignUlid('room_id')->constrained();
            $table->foreignUlid('tenant_id')->constrained('users');
            $table->string('source', 20);
            $table->ulid('application_id')->nullable();
            $table->ulid('previous_tenancy_id')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20);
            $table->bigInteger('rent_amount');
            $table->smallInteger('billing_cycle_months')->default(1);
            $table->bigInteger('cycle_amount');
            $table->smallInteger('billing_day');
            $table->date('next_period_start');
            $table->bigInteger('deposit_amount')->default(0);
            $table->string('deposit_status', 20)->default('tidak_ada');
            $table->text('deposit_note')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 40)->nullable();
            $table->text('end_note')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'status']);
            $table->index(['tenant_id', 'status']);
            $table->index(['room_id', 'status']);
        });

        Schema::create('rental_applications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('number', 24)->unique();
            $table->foreignUlid('applicant_id')->constrained('users');
            $table->foreignUlid('owner_id')->constrained('users');
            $table->foreignUlid('property_id')->constrained();
            $table->foreignUlid('room_type_id')->constrained();
            $table->foreignUlid('room_id')->nullable()->constrained();
            $table->date('move_in_date');
            $table->smallInteger('billing_cycle_months')->default(1);
            $table->bigInteger('quoted_rent_amount');
            $table->bigInteger('quoted_deposit_amount')->default(0);
            $table->text('message')->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('response_deadline_at');
            $table->string('rejection_reason', 40)->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamp('payment_deadline_at')->nullable();
            $table->ulid('first_invoice_id')->nullable();
            $table->ulid('tenancy_id')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'status', 'created_at']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('number', 24)->unique();
            $table->string('type', 20);
            $table->foreignUlid('owner_id')->constrained('users');
            $table->foreignUlid('property_id')->constrained();
            $table->foreignUlid('tenancy_id')->nullable()->constrained();
            $table->foreignUlid('application_id')->nullable()->constrained('rental_applications');
            $table->foreignUlid('tenant_id')->constrained('users');
            $table->foreignUlid('room_id')->constrained();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->date('issue_date');
            $table->date('due_date');
            $table->timestamp('payable_until')->nullable();
            $table->bigInteger('subtotal_amount');
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('total_amount');
            $table->string('status', 20)->default('belum_dibayar');
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_via', 10)->nullable();
            $table->text('manual_payment_note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->string('pay_token', 64)->unique();
            $table->timestamp('pay_token_expires_at');
            $table->foreignUlid('created_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'status', 'due_date']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('description', 160);
            $table->smallInteger('quantity')->default(1);
            $table->bigInteger('unit_amount');
            $table->bigInteger('amount');
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('owner_id')->constrained('users');
            $table->string('channel', 10);
            $table->string('provider', 20)->nullable();
            $table->string('provider_invoice_id', 64)->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->string('method', 30)->nullable();
            $table->bigInteger('amount');
            $table->bigInteger('fee_amount')->nullable();
            $table->string('status', 20);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('failure_reason', 120)->nullable();
            $table->foreignUlid('recorded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['owner_id', 'status', 'paid_at']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('owner_id')->constrained('users');
            $table->foreignUlid('property_id')->constrained();
            $table->string('category', 20);
            $table->bigInteger('amount');
            $table->date('spent_on');
            $table->string('description')->nullable();
            $table->string('receipt_path')->nullable();
            $table->foreignUlid('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['owner_id', 'spent_on']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('number', 24)->unique();
            $table->foreignUlid('owner_id')->constrained('users');
            $table->foreignUlid('property_id')->constrained();
            $table->foreignUlid('room_id')->constrained();
            $table->foreignUlid('tenancy_id')->constrained();
            $table->foreignUlid('tenant_id')->constrained('users');
            $table->string('category', 20);
            $table->string('title', 120);
            $table->text('description');
            $table->string('status', 20)->default('menunggu');
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'status', 'created_at']);
        });

        Schema::create('complaint_updates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('author_id')->constrained('users');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'complaint_updates', 'complaints', 'expenses', 'payments', 'invoice_items', 'invoices',
            'rental_applications', 'tenancies', 'favorites', 'rooms', 'facility_room_type', 'room_types',
            'facility_property', 'property_photos', 'properties', 'facilities', 'areas',
            'tenant_profiles', 'owner_profiles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
