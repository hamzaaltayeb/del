<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name_ar', 180);
            $table->string('name_en', 180)->nullable();
            $table->string('warehouse_type', 30);
            $table->foreignId('facility_id')
                ->nullable()
                ->constrained('health_facilities')
                ->restrictOnDelete();
            $table->foreignId('locality_id')
                ->nullable()
                ->constrained('localities')
                ->restrictOnDelete();
            $table->foreignId('facility_department_id')
                ->nullable()
                ->constrained('facility_departments')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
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

            $table->index(['facility_id', 'warehouse_type', 'is_active'], 'idx_warehouses_facility_type_active');
        });

        DB::statement(
            "ALTER TABLE warehouses ADD CONSTRAINT chk_warehouses_type CHECK (warehouse_type IN ('CENTRAL_WAREHOUSE', 'REGIONAL_WAREHOUSE', 'FACILITY_STORE', 'PHARMACY_STORE', 'LABORATORY_STORE', 'OXYGEN_STORE'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
