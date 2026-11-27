<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_equipment', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('facility_id')
                ->constrained('health_facilities')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('facility_department_id')->nullable();
            $table->string('asset_code', 60)->nullable();
            $table->string('name_ar', 180);
            $table->string('name_en', 180)->nullable();
            $table->string('category', 50);
            $table->unsignedInteger('quantity_total')->default(1);
            $table->unsignedInteger('quantity_functional')->default(1);
            $table->string('condition_status', 30)->default('GOOD');
            $table->string('manufacturer', 120)->nullable();
            $table->string('model_number', 120)->nullable();
            $table->string('serial_number', 120)->nullable();
            $table->date('last_inspected_at')->nullable();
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

            $table->foreign(['facility_department_id', 'facility_id'], 'fk_equip_dept_facility')
                ->references(['id', 'facility_id'])
                ->on('facility_departments')
                ->restrictOnDelete();

            $table->unique(['facility_id', 'asset_code'], 'uq_facility_equip_asset_code');
            $table->index(['facility_id', 'category', 'condition_status'], 'idx_facility_equip_cat_cond');
        });

        DB::statement(
            "ALTER TABLE facility_equipment ADD CONSTRAINT chk_equip_category CHECK (category IN ('DIAGNOSTIC', 'SURGICAL', 'LIFE_SUPPORT', 'LABORATORY', 'RADIOLOGY', 'COLD_CHAIN', 'POWER_WATER', 'IT_COMMUNICATION', 'OTHER'))"
        );
        DB::statement(
            "ALTER TABLE facility_equipment ADD CONSTRAINT chk_equip_condition CHECK (condition_status IN ('NEW', 'GOOD', 'FAIR', 'NEEDS_REPAIR', 'OUT_OF_SERVICE'))"
        );
        DB::statement(
            'ALTER TABLE facility_equipment ADD CONSTRAINT chk_equip_quantities CHECK (quantity_total >= 1 AND quantity_functional <= quantity_total)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_equipment');
    }
};
