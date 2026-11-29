<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oxygen_cylinder_movements', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('oxygen_cylinder_id')
                ->constrained('oxygen_cylinders')
                ->restrictOnDelete();
            $table->string('reference_code', 64)->index();
            $table->string('movement_type', 30)->index();
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->foreignId('from_facility_id')
                ->nullable()
                ->constrained('health_facilities')
                ->restrictOnDelete();
            $table->foreignId('to_facility_id')
                ->nullable()
                ->constrained('health_facilities')
                ->restrictOnDelete();
            $table->foreignId('from_department_id')
                ->nullable()
                ->constrained('facility_departments')
                ->nullOnDelete();
            $table->foreignId('to_department_id')
                ->nullable()
                ->constrained('facility_departments')
                ->nullOnDelete();
            $table->decimal('pressure_bar', 8, 2)->nullable();
            $table->decimal('volume_liters', 10, 2)->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('performed_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamp('performed_at')->useCurrent()->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['oxygen_cylinder_id', 'id'], 'idx_oxygen_mov_cyl_seq');
        });

        DB::statement(
            "ALTER TABLE oxygen_cylinder_movements
                ADD CONSTRAINT chk_oxygen_mov_type CHECK (movement_type IN ('RECEIVE', 'FILL', 'DISPATCH', 'RETURN', 'TRANSFER', 'MAINTENANCE_START', 'MAINTENANCE_COMPLETE', 'MARK_DAMAGED', 'WITHDRAW', 'ADJUSTMENT'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('oxygen_cylinder_movements');
    }
};
