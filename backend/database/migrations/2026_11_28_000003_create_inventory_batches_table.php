<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_batches', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();
            $table->string('item_type', 20);
            $table->foreignId('medicine_catalog_id')
                ->nullable()
                ->constrained('medicine_catalog')
                ->restrictOnDelete();
            $table->foreignId('lab_supply_catalog_id')
                ->nullable()
                ->constrained('lab_supply_catalog')
                ->restrictOnDelete();
            $table->string('batch_number', 80);
            $table->string('unit_of_measure', 40)->default('UNIT');
            $table->decimal('quantity_received', 14, 3);
            $table->decimal('quantity_remaining', 14, 3);
            $table->decimal('low_stock_threshold', 14, 3)->default(0);
            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('receiving_reference', 80)->nullable();
            $table->string('supplier_name', 160)->nullable();
            $table->string('storage_location', 120)->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->foreignId('received_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['warehouse_id', 'medicine_catalog_id', 'batch_number'], 'uq_inv_batch_med');
            $table->unique(['warehouse_id', 'lab_supply_catalog_id', 'batch_number'], 'uq_inv_batch_lab');
            $table->index(['warehouse_id', 'item_type', 'medicine_catalog_id', 'expiry_date', 'quantity_remaining'], 'idx_inv_batches_med_fefo');
            $table->index(['warehouse_id', 'item_type', 'lab_supply_catalog_id', 'expiry_date', 'quantity_remaining'], 'idx_inv_batches_lab_fefo');
            $table->index(['expiry_date', 'quantity_remaining'], 'idx_inv_batches_expiry');
        });

        DB::statement(
            "ALTER TABLE inventory_batches
                ADD CONSTRAINT chk_inv_batch_item_type CHECK (item_type IN ('MEDICINE', 'LAB_SUPPLY')),
                ADD CONSTRAINT chk_inv_batch_item_ref CHECK (
                    (item_type = 'MEDICINE' AND medicine_catalog_id IS NOT NULL AND lab_supply_catalog_id IS NULL)
                    OR
                    (item_type = 'LAB_SUPPLY' AND lab_supply_catalog_id IS NOT NULL AND medicine_catalog_id IS NULL)
                ),
                ADD CONSTRAINT chk_inv_batch_quantities CHECK (quantity_received >= 0 AND quantity_remaining >= 0 AND low_stock_threshold >= 0),
                ADD CONSTRAINT chk_inv_batch_dates CHECK (manufacturing_date IS NULL OR expiry_date IS NULL OR expiry_date >= manufacturing_date)"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_batches');
    }
};
