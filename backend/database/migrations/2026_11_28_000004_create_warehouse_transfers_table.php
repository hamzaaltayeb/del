<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_transfers', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('transfer_reference', 64)->unique();
            $table->foreignId('source_warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();
            $table->foreignId('destination_warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();
            $table->string('status', 30)->default('DISPATCHED')->index();
            $table->text('notes')->nullable();
            $table->text('discrepancy_notes')->nullable();
            $table->foreignId('dispatched_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamp('dispatched_at')->useCurrent();
            $table->foreignId('received_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['source_warehouse_id', 'status'], 'idx_transfers_src_status');
            $table->index(['destination_warehouse_id', 'status'], 'idx_transfers_dst_status');
        });

        DB::statement(
            "ALTER TABLE warehouse_transfers
                ADD CONSTRAINT chk_transfers_status CHECK (status IN ('DISPATCHED', 'PARTIALLY_RECEIVED', 'RECEIVED', 'CANCELLED')),
                ADD CONSTRAINT chk_transfers_diff_warehouses CHECK (source_warehouse_id <> destination_warehouse_id)"
        );

        Schema::create('warehouse_transfer_items', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('transfer_id')
                ->constrained('warehouse_transfers')
                ->cascadeOnDelete();
            $table->foreignId('source_batch_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();
            $table->foreignId('destination_batch_id')
                ->nullable()
                ->constrained('inventory_batches')
                ->nullOnDelete();
            $table->decimal('quantity_dispatched', 14, 3);
            $table->decimal('quantity_received', 14, 3)->default(0);
            $table->decimal('discrepancy_quantity', 14, 3)->default(0);
            $table->string('discrepancy_reason', 255)->nullable();
            $table->timestamps();
        });

        DB::statement(
            "ALTER TABLE warehouse_transfer_items
                ADD CONSTRAINT chk_transfer_items_qty CHECK (quantity_dispatched > 0 AND quantity_received >= 0 AND discrepancy_quantity >= 0 AND (quantity_received + discrepancy_quantity) <= quantity_dispatched)"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_transfer_items');
        Schema::dropIfExists('warehouse_transfers');
    }
};
