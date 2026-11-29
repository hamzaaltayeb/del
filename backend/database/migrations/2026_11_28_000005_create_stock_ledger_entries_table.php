<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_ledger_entries', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('reference_code', 64)->index();
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();
            $table->foreignId('batch_id')
                ->constrained('inventory_batches')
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
            $table->string('movement_type', 30)->index();
            $table->decimal('quantity_delta', 14, 3);
            $table->decimal('balance_after', 14, 3);
            $table->foreignId('destination_facility_id')
                ->nullable()
                ->constrained('health_facilities')
                ->restrictOnDelete();
            $table->foreignId('destination_department_id')
                ->nullable()
                ->constrained('facility_departments')
                ->nullOnDelete();
            $table->foreignId('destination_warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->restrictOnDelete();
            $table->foreignId('transfer_id')
                ->nullable()
                ->constrained('warehouse_transfers')
                ->restrictOnDelete();
            $table->string('reason', 255)->nullable();
            $table->boolean('is_exceptional_expired_issue')->default(false);
            $table->foreignId('performed_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamp('performed_at')->useCurrent()->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['warehouse_id', 'movement_type', 'performed_at'], 'idx_ledger_warehouse_type_date');
            $table->index(['batch_id', 'id'], 'idx_ledger_batch_seq');
        });

        DB::statement(
            "ALTER TABLE stock_ledger_entries
                ADD CONSTRAINT chk_ledger_item_type CHECK (item_type IN ('MEDICINE', 'LAB_SUPPLY')),
                ADD CONSTRAINT chk_ledger_movement_type CHECK (movement_type IN ('OPENING_BALANCE', 'RECEIPT', 'ISSUE', 'TRANSFER_OUT', 'TRANSFER_IN', 'RETURN', 'ADJUSTMENT', 'LOSS_DAMAGE', 'EXPIRY_DISPOSAL')),
                ADD CONSTRAINT chk_ledger_balance_non_neg CHECK (balance_after >= 0)"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ledger_entries');
    }
};
