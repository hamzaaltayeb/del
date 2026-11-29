<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_supply_catalog', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 180);
            $table->string('name_en', 180)->nullable();
            $table->string('category', 30)->index();
            $table->string('unit_of_measure', 40)->default('BOX');
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        DB::statement(
            "ALTER TABLE lab_supply_catalog ADD CONSTRAINT chk_lab_supply_category CHECK (category IN ('REAGENT', 'CONSUMABLE', 'KIT', 'CONTROL'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_supply_catalog');
    }
};
