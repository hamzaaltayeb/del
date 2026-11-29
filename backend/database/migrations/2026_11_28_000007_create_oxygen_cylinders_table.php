<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oxygen_cylinders', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('facility_id')
                ->constrained('health_facilities')
                ->restrictOnDelete();
            $table->foreignId('warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->nullOnDelete();
            $table->foreignId('facility_department_id')
                ->nullable()
                ->constrained('facility_departments')
                ->nullOnDelete();
            $table->string('serial_number', 80)->unique();
            $table->decimal('capacity_liters', 10, 2);
            $table->string('gas_type', 40)->default('MEDICAL_OXYGEN');
            $table->string('status', 30)->default('FULL')->index();
            $table->string('current_location_note', 160)->nullable();
            $table->timestamp('last_filled_at')->nullable();
            $table->date('last_inspected_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['facility_id', 'status'], 'idx_oxygen_cyl_facility_status');
        });

        DB::statement(
            "ALTER TABLE oxygen_cylinders
                ADD CONSTRAINT chk_oxygen_cyl_capacity CHECK (capacity_liters > 0),
                ADD CONSTRAINT chk_oxygen_cyl_status CHECK (status IN ('FULL', 'EMPTY', 'IN_USE', 'MAINTENANCE', 'DAMAGED', 'WITHDRAWN'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('oxygen_cylinders');
    }
};
