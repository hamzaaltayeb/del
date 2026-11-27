<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('employee_code', 50)->unique();
            $table->string('full_name_ar', 150);
            $table->string('full_name_en', 150)->nullable();
            $table->string('cadre_category', 40);
            $table->string('specialization_ar', 150)->nullable();
            $table->string('specialization_en', 150)->nullable();
            $table->string('license_number', 80)->nullable();
            $table->string('employment_type', 30)->default('PERMANENT');
            $table->string('employment_status', 30)->default('ACTIVE');
            $table->foreignId('primary_facility_id')
                ->nullable()
                ->constrained('health_facilities')
                ->nullOnDelete();
            $table->string('private_phone', 40)->nullable();
            $table->string('private_email', 190)->nullable();
            $table->string('national_id_masked', 30)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->foreignId('updated_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['cadre_category', 'employment_status'], 'idx_staff_cadre_status');
        });

        DB::statement(
            "ALTER TABLE staff_members ADD CONSTRAINT chk_staff_cadre CHECK (cadre_category IN ('PHYSICIAN', 'SPECIALIST', 'PHARMACIST', 'NURSE', 'MIDWIFE', 'LAB_TECHNICIAN', 'RADIOLOGY_TECHNICIAN', 'ANESTHESIA_TECHNICIAN', 'ADMIN_SUPPORT', 'OTHER'))"
        );
        DB::statement(
            "ALTER TABLE staff_members ADD CONSTRAINT chk_staff_emp_type CHECK (employment_type IN ('PERMANENT', 'CONTRACT', 'SECONDED', 'VOLUNTEER'))"
        );
        DB::statement(
            "ALTER TABLE staff_members ADD CONSTRAINT chk_staff_emp_status CHECK (employment_status IN ('ACTIVE', 'ON_LEAVE', 'SUSPENDED', 'ARCHIVED'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_members');
    }
};
