<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statistical_indicators', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name_ar', 180);
            $table->string('name_en', 180);
            $table->string('aggregation_role', 30);
            $table->string('reporting_level', 30);
            $table->foreignId('parent_indicator_id')
                ->nullable()
                ->constrained('statistical_indicators')
                ->nullOnDelete();
            $table->string('unit', 40)->default('cases');
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        DB::statement(
            "ALTER TABLE statistical_indicators ADD CONSTRAINT chk_statistical_indicators_role CHECK (aggregation_role IN ('PRIMARY_TOTAL', 'SUBSET_BREAKDOWN'))"
        );
        DB::statement(
            "ALTER TABLE statistical_indicators ADD CONSTRAINT chk_statistical_indicators_level CHECK (reporting_level IN ('FACILITY_ONLY', 'DEPARTMENT_ONLY', 'BOTH_PERMITTED'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('statistical_indicators');
    }
};
