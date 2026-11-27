<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_needs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('facility_id')
                ->constrained('health_facilities')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('facility_department_id')->nullable();
            $table->string('category', 40);
            $table->string('title_ar', 200);
            $table->string('title_en', 200)->nullable();
            $table->text('description');
            $table->string('priority', 20)->default('MEDIUM');
            $table->unsignedInteger('requested_quantity')->default(1);
            $table->string('unit_label', 50)->nullable();
            $table->string('status', 30)->default('OPEN');
            $table->date('reported_date');
            $table->date('target_date')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('internal_notes')->nullable();
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->foreignId('updated_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamps();

            $table->foreign(['facility_department_id', 'facility_id'], 'fk_needs_dept_facility')
                ->references(['id', 'facility_id'])
                ->on('facility_departments')
                ->restrictOnDelete();

            $table->index(['facility_id', 'status', 'priority'], 'idx_facility_needs_status_prio');
            $table->index(['category', 'status'], 'idx_facility_needs_cat_status');
        });

        DB::statement(
            "ALTER TABLE facility_needs ADD CONSTRAINT chk_needs_category CHECK (category IN ('EQUIPMENT', 'STAFFING', 'INFRASTRUCTURE', 'POWER_WATER', 'MEDICAL_SUPPLIES', 'TRANSPORT', 'OTHER'))"
        );
        DB::statement(
            "ALTER TABLE facility_needs ADD CONSTRAINT chk_needs_priority CHECK (priority IN ('LOW', 'MEDIUM', 'HIGH', 'CRITICAL'))"
        );
        DB::statement(
            "ALTER TABLE facility_needs ADD CONSTRAINT chk_needs_status CHECK (status IN ('OPEN', 'UNDER_REVIEW', 'APPROVED', 'FULFILLED', 'DEFERRED', 'CANCELLED'))"
        );
        DB::statement(
            'ALTER TABLE facility_needs ADD CONSTRAINT chk_needs_quantity CHECK (requested_quantity >= 1)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_needs');
    }
};
