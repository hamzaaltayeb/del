<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_assignments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('staff_member_id')
                ->constrained('staff_members')
                ->restrictOnDelete();
            $table->foreignId('facility_id')
                ->constrained('health_facilities')
                ->restrictOnDelete();
            $table->unsignedBigInteger('facility_department_id')->nullable();
            $table->string('assignment_role_ar', 120);
            $table->string('assignment_role_en', 120)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(true)->index();
            $table->string('status', 30)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamps();

            $table->foreign(['facility_department_id', 'facility_id'], 'fk_staff_assign_dept_facility')
                ->references(['id', 'facility_id'])
                ->on('facility_departments')
                ->restrictOnDelete();

            $table->index(['facility_id', 'is_current'], 'idx_staff_assign_fac_current');
            $table->index(['staff_member_id', 'is_current'], 'idx_staff_assign_member_current');
        });

        DB::statement(
            "ALTER TABLE staff_assignments ADD CONSTRAINT chk_staff_assign_status CHECK (status IN ('ACTIVE', 'COMPLETED', 'TRANSFERRED', 'CANCELLED'))"
        );
        DB::statement(
            'ALTER TABLE staff_assignments ADD CONSTRAINT chk_staff_assign_dates CHECK (end_date IS NULL OR end_date >= start_date)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_assignments');
    }
};
