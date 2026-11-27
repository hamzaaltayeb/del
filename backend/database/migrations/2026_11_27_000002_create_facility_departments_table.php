<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_departments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('facility_id')
                ->constrained('health_facilities')
                ->cascadeOnDelete();
            $table->foreignId('department_catalog_id')
                ->constrained('department_catalog')
                ->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->string('operational_status', 30)->default('OPERATIONAL');
            $table->unsignedInteger('bed_capacity')->default(0);
            $table->string('service_hours', 100)->nullable();
            $table->boolean('is_public_visible')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['facility_id', 'department_catalog_id'], 'uq_facility_department_catalog');
            $table->unique(['id', 'facility_id'], 'uq_facility_departments_id_facility');
        });

        DB::statement(
            "ALTER TABLE facility_departments ADD CONSTRAINT chk_facility_depts_status CHECK (operational_status IN ('OPERATIONAL', 'LIMITED', 'SUSPENDED'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_departments');
    }
};
