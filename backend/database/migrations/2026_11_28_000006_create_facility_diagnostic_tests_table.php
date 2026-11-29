<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_diagnostic_tests', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('facility_id')
                ->constrained('health_facilities')
                ->cascadeOnDelete();
            $table->foreignId('diagnostic_test_catalog_id')
                ->constrained('diagnostic_test_catalog')
                ->restrictOnDelete();
            $table->foreignId('facility_department_id')
                ->nullable()
                ->constrained('facility_departments')
                ->nullOnDelete();
            $table->foreignId('facility_equipment_id')
                ->nullable()
                ->constrained('facility_equipment')
                ->nullOnDelete();
            $table->foreignId('required_lab_supply_id')
                ->nullable()
                ->constrained('lab_supply_catalog')
                ->nullOnDelete();
            $table->boolean('is_available')->default(true)->index();
            $table->string('availability_status', 30)->default('AVAILABLE')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['facility_id', 'diagnostic_test_catalog_id'], 'uq_facility_diag_test');
        });

        DB::statement(
            "ALTER TABLE facility_diagnostic_tests ADD CONSTRAINT chk_fac_diag_status CHECK (availability_status IN ('AVAILABLE', 'LIMITED', 'UNAVAILABLE', 'MAINTENANCE'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_diagnostic_tests');
    }
};
