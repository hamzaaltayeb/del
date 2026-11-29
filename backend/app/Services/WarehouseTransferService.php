<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\StockLedgerEntry;
use App\Models\UserAccount;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Models\WarehouseTransferItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WarehouseTransferService
{
    public function dispatch(array $data, UserAccount $actor): WarehouseTransfer
    {
        return DB::transaction(function () use ($data, $actor): WarehouseTransfer {
            $source = Warehouse::findOrFail($data['source_warehouse_id']);
            $dest = Warehouse::findOrFail($data['destination_warehouse_id']);

            if ($source->id === $dest->id) {
                throw ValidationException::withMessages([
                    'destination_warehouse_id' => ['Source and destination warehouses must be different.'],
                ]);
            }

            if (! $source->is_active || ! $dest->is_active) {
                throw ValidationException::withMessages([
                    'warehouse' => ['Both source and destination warehouses must be active.'],
                ]);
            }

            $reference = $data['transfer_reference'] ?? ('TRF-'.strtoupper(Str::random(8)));
            $today = Carbon::today()->toDateString();

            $transfer = WarehouseTransfer::create([
                'transfer_reference' => $reference,
                'source_warehouse_id' => $source->id,
                'destination_warehouse_id' => $dest->id,
                'status' => WarehouseTransfer::STATUS_DISPATCHED,
                'notes' => $data['notes'] ?? null,
                'dispatched_by_user_id' => $actor->id,
                'dispatched_at' => now(),
            ]);

            $itemsInput = $data['items'];
            $sourceBatchIds = array_map(
                static fn (array $itemInput): int => (int) $itemInput['source_batch_id'],
                $itemsInput
            );
            if (count($sourceBatchIds) !== count(array_unique($sourceBatchIds))) {
                throw ValidationException::withMessages([
                    'items' => ['Duplicate source_batch_id values are not allowed in a single warehouse transfer.'],
                ]);
            }

            usort($itemsInput, static fn (array $a, array $b): int => ((int) $a['source_batch_id']) <=> ((int) $b['source_batch_id']));

            foreach ($itemsInput as $itemInput) {
                /** @var InventoryBatch $batch */
                $batch = InventoryBatch::whereKey($itemInput['source_batch_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($batch->warehouse_id !== $source->id) {
                    throw ValidationException::withMessages([
                        'items' => ["Batch {$batch->batch_number} does not belong to the source warehouse."],
                    ]);
                }

                if ($batch->expiry_date !== null && $batch->expiry_date->toDateString() < $today) {
                    throw ValidationException::withMessages([
                        'items' => ["Batch {$batch->batch_number} is expired and cannot be transferred."],
                    ]);
                }

                $qty = round((float) $itemInput['quantity'], 3);
                $available = round((float) $batch->quantity_remaining, 3);
                if ($available + 0.0001 < $qty) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock in batch {$batch->batch_number}. Available: {$available}, requested: {$qty}."],
                    ]);
                }

                $newBalance = round($available - $qty, 3);
                $batch->quantity_remaining = $newBalance;
                $batch->save();

                WarehouseTransferItem::create([
                    'transfer_id' => $transfer->id,
                    'source_batch_id' => $batch->id,
                    'quantity_dispatched' => $qty,
                    'quantity_received' => 0,
                    'discrepancy_quantity' => 0,
                ]);

                StockLedgerEntry::create([
                    'reference_code' => $reference,
                    'warehouse_id' => $source->id,
                    'batch_id' => $batch->id,
                    'item_type' => $batch->item_type,
                    'medicine_catalog_id' => $batch->medicine_catalog_id,
                    'lab_supply_catalog_id' => $batch->lab_supply_catalog_id,
                    'movement_type' => StockLedgerEntry::TYPE_TRANSFER_OUT,
                    'quantity_delta' => -$qty,
                    'balance_after' => $newBalance,
                    'destination_warehouse_id' => $dest->id,
                    'destination_facility_id' => $dest->facility_id,
                    'transfer_id' => $transfer->id,
                    'reason' => $data['notes'] ?? 'Warehouse transfer dispatch',
                    'performed_by_user_id' => $actor->id,
                    'performed_at' => now(),
                ]);
            }

            return $transfer->load(['sourceWarehouse', 'destinationWarehouse', 'items.sourceBatch']);
        });
    }

    public function confirmReceipt(WarehouseTransfer $transfer, array $data, UserAccount $actor): WarehouseTransfer
    {
        return DB::transaction(function () use ($transfer, $data, $actor): WarehouseTransfer {
            /** @var WarehouseTransfer $lockedTransfer */
            $lockedTransfer = WarehouseTransfer::whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransfer->status !== WarehouseTransfer::STATUS_DISPATCHED) {
                throw ValidationException::withMessages([
                    'status' => ["Only DISPATCHED transfers can be confirmed for receipt. Current status: {$lockedTransfer->status}."],
                ]);
            }

            /** @var Warehouse $destWarehouse */
            $destWarehouse = Warehouse::whereKey($lockedTransfer->destination_warehouse_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $destWarehouse->is_active) {
                throw ValidationException::withMessages([
                    'destination_warehouse_id' => ['Cannot confirm transfer receipt into an inactive destination warehouse.'],
                ]);
            }

            $itemsById = WarehouseTransferItem::query()
                ->where('transfer_id', $lockedTransfer->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->with('sourceBatch')
                ->get()
                ->keyBy('id');

            $submittedIds = array_map(
                static fn (array $itemInput): int => (int) $itemInput['transfer_item_id'],
                $data['items']
            );

            if (count($submittedIds) !== count(array_unique($submittedIds))) {
                throw ValidationException::withMessages([
                    'items' => ['Duplicate transfer_item_id values are not allowed in a single receipt confirmation.'],
                ]);
            }

            $dbIds = $itemsById->keys()->map(static fn (mixed $id): int => (int) $id)->all();
            $extraIds = array_values(array_diff($submittedIds, $dbIds));
            if ($extraIds !== []) {
                throw ValidationException::withMessages([
                    'items' => ['Submitted transfer items do not belong to this transfer: '.implode(', ', $extraIds).'.'],
                ]);
            }

            $missingIds = array_values(array_diff($dbIds, $submittedIds));
            if ($missingIds !== []) {
                throw ValidationException::withMessages([
                    'items' => ['Receipt confirmation must account for every dispatched item in this transfer. Missing item IDs: '.implode(', ', $missingIds).'.'],
                ]);
            }

            $hasDiscrepancy = false;

            foreach ($data['items'] as $itemInput) {
                /** @var WarehouseTransferItem $item */
                $item = $itemsById->get((int) $itemInput['transfer_item_id']);

                $qtyReceived = round((float) $itemInput['quantity_received'], 3);
                $qtyDispatched = round((float) $item->quantity_dispatched, 3);

                if ($qtyReceived < 0 || $qtyReceived > $qtyDispatched + 0.0001) {
                    throw ValidationException::withMessages([
                        'items' => ["Received quantity ({$qtyReceived}) for item #{$item->id} must be between 0 and {$qtyDispatched}."],
                    ]);
                }

                $discrepancy = round($qtyDispatched - $qtyReceived, 3);

                if (array_key_exists('discrepancy_quantity', $itemInput) && $itemInput['discrepancy_quantity'] !== null) {
                    $declared = round((float) $itemInput['discrepancy_quantity'], 3);
                    if (abs($declared - $discrepancy) > 0.0001) {
                        throw ValidationException::withMessages([
                            'items' => ["Discrepancy quantity for item #{$item->id} must equal unreceived quantity ({$discrepancy})."],
                        ]);
                    }
                }

                $discrepancyReason = isset($itemInput['discrepancy_reason'])
                    ? trim((string) $itemInput['discrepancy_reason'])
                    : '';

                if ($discrepancy > 0.0001) {
                    $hasDiscrepancy = true;
                    if ($discrepancyReason === '') {
                        throw ValidationException::withMessages([
                            'items' => ["A discrepancy reason is required for item #{$item->id} because received quantity ({$qtyReceived}) is less than dispatched quantity ({$qtyDispatched})."],
                        ]);
                    }
                }

                $sourceBatch = $item->sourceBatch;
                $destBatch = null;

                if ($qtyReceived > 0) {
                    $catalogCol = $sourceBatch->item_type === InventoryBatch::ITEM_TYPE_MEDICINE
                        ? 'medicine_catalog_id'
                        : 'lab_supply_catalog_id';

                    $destBatch = InventoryBatch::query()
                        ->where('warehouse_id', $lockedTransfer->destination_warehouse_id)
                        ->where('item_type', $sourceBatch->item_type)
                        ->where($catalogCol, $sourceBatch->{$catalogCol})
                        ->where('batch_number', $sourceBatch->batch_number)
                        ->lockForUpdate()
                        ->first();

                    if ($destBatch) {
                        $destBatch->quantity_received = round((float) $destBatch->quantity_received + $qtyReceived, 3);
                        $destBatch->quantity_remaining = round((float) $destBatch->quantity_remaining + $qtyReceived, 3);
                        $destBatch->save();
                    } else {
                        $destBatch = InventoryBatch::create([
                            'warehouse_id' => $lockedTransfer->destination_warehouse_id,
                            'item_type' => $sourceBatch->item_type,
                            'medicine_catalog_id' => $sourceBatch->medicine_catalog_id,
                            'lab_supply_catalog_id' => $sourceBatch->lab_supply_catalog_id,
                            'batch_number' => $sourceBatch->batch_number,
                            'unit_of_measure' => $sourceBatch->unit_of_measure,
                            'quantity_received' => $qtyReceived,
                            'quantity_remaining' => $qtyReceived,
                            'low_stock_threshold' => $sourceBatch->low_stock_threshold,
                            'manufacturing_date' => $sourceBatch->manufacturing_date,
                            'expiry_date' => $sourceBatch->expiry_date,
                            'receiving_reference' => $lockedTransfer->transfer_reference,
                            'supplier_name' => $sourceBatch->supplier_name,
                            'storage_location' => $sourceBatch->storage_location,
                            'received_at' => now(),
                            'received_by_user_id' => $actor->id,
                        ]);
                    }

                    StockLedgerEntry::create([
                        'reference_code' => $lockedTransfer->transfer_reference,
                        'warehouse_id' => $lockedTransfer->destination_warehouse_id,
                        'batch_id' => $destBatch->id,
                        'item_type' => $destBatch->item_type,
                        'medicine_catalog_id' => $destBatch->medicine_catalog_id,
                        'lab_supply_catalog_id' => $destBatch->lab_supply_catalog_id,
                        'movement_type' => StockLedgerEntry::TYPE_TRANSFER_IN,
                        'quantity_delta' => $qtyReceived,
                        'balance_after' => (float) $destBatch->quantity_remaining,
                        'transfer_id' => $lockedTransfer->id,
                        'reason' => $data['discrepancy_notes'] ?? 'Warehouse transfer receipt confirmation',
                        'performed_by_user_id' => $actor->id,
                        'performed_at' => now(),
                    ]);
                }

                $item->update([
                    'destination_batch_id' => $destBatch?->id,
                    'quantity_received' => $qtyReceived,
                    'discrepancy_quantity' => $discrepancy,
                    'discrepancy_reason' => $discrepancyReason !== '' ? $discrepancyReason : null,
                ]);
            }

            $lockedTransfer->update([
                'status' => $hasDiscrepancy
                    ? WarehouseTransfer::STATUS_PARTIALLY_RECEIVED
                    : WarehouseTransfer::STATUS_RECEIVED,
                'discrepancy_notes' => $data['discrepancy_notes'] ?? null,
                'received_by_user_id' => $actor->id,
                'received_at' => now(),
            ]);

            return $lockedTransfer->load(['sourceWarehouse', 'destinationWarehouse', 'items.sourceBatch', 'items.destinationBatch']);
        });
    }

    /**
     * Cancel an unreceived DISPATCHED warehouse transfer and atomically restore original source batch balances.
     */
    public function cancel(WarehouseTransfer $transfer, string $reason, UserAccount $actor): WarehouseTransfer
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => ['A cancellation reason is required.'],
            ]);
        }

        return DB::transaction(function () use ($transfer, $cleanReason, $actor): WarehouseTransfer {
            /** @var WarehouseTransfer $lockedTransfer */
            $lockedTransfer = WarehouseTransfer::whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransfer->status !== WarehouseTransfer::STATUS_DISPATCHED) {
                throw ValidationException::withMessages([
                    'status' => ["Only DISPATCHED transfers with no confirmed receipt can be cancelled. Current status: {$lockedTransfer->status}."],
                ]);
            }

            $items = WarehouseTransferItem::query()
                ->where('transfer_id', $lockedTransfer->id)
                ->orderBy('source_batch_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($items as $item) {
                if ((float) $item->quantity_received > 0.0001 || $item->destination_batch_id !== null) {
                    throw ValidationException::withMessages([
                        'status' => ['Cannot cancel a transfer that already has recorded receipts.'],
                    ]);
                }

                /** @var InventoryBatch $sourceBatch */
                $sourceBatch = InventoryBatch::whereKey($item->source_batch_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $restoreQty = round((float) $item->quantity_dispatched, 3);
                $newBalance = round((float) $sourceBatch->quantity_remaining + $restoreQty, 3);

                $sourceBatch->quantity_remaining = $newBalance;
                $sourceBatch->save();

                StockLedgerEntry::create([
                    'reference_code' => $lockedTransfer->transfer_reference.'-CANCEL',
                    'warehouse_id' => $lockedTransfer->source_warehouse_id,
                    'batch_id' => $sourceBatch->id,
                    'item_type' => $sourceBatch->item_type,
                    'medicine_catalog_id' => $sourceBatch->medicine_catalog_id,
                    'lab_supply_catalog_id' => $sourceBatch->lab_supply_catalog_id,
                    'movement_type' => StockLedgerEntry::TYPE_ADJUSTMENT,
                    'quantity_delta' => $restoreQty,
                    'balance_after' => $newBalance,
                    'destination_warehouse_id' => $lockedTransfer->destination_warehouse_id,
                    'transfer_id' => $lockedTransfer->id,
                    'reason' => "Transfer cancelled: {$cleanReason}",
                    'performed_by_user_id' => $actor->id,
                    'performed_at' => now(),
                ]);
            }

            $lockedTransfer->update([
                'status' => WarehouseTransfer::STATUS_CANCELLED,
                'discrepancy_notes' => "Cancelled: {$cleanReason}",
                'received_by_user_id' => $actor->id,
                'received_at' => now(),
            ]);

            return $lockedTransfer->load(['sourceWarehouse', 'destinationWarehouse', 'items.sourceBatch', 'items.destinationBatch']);
        });
    }
}
