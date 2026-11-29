<?php

namespace App\Services;

use App\Models\FacilityDepartment;
use App\Models\InventoryBatch;
use App\Models\StockLedgerEntry;
use App\Models\UserAccount;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function receiveBatch(array $data, UserAccount $actor): InventoryBatch
    {
        return DB::transaction(function () use ($data, $actor): InventoryBatch {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);
            if (! $warehouse->is_active) {
                throw ValidationException::withMessages([
                    'warehouse_id' => ['Cannot receive stock into an inactive warehouse.'],
                ]);
            }

            $qty = (float) $data['quantity_received'];
            $movementType = $data['movement_type'] ?? StockLedgerEntry::TYPE_RECEIPT;
            $reference = $data['receiving_reference'] ?? ('RCV-'.strtoupper(Str::random(8)));

            $batch = InventoryBatch::create([
                'warehouse_id' => $warehouse->id,
                'item_type' => $data['item_type'],
                'medicine_catalog_id' => $data['item_type'] === InventoryBatch::ITEM_TYPE_MEDICINE
                    ? $data['medicine_catalog_id']
                    : null,
                'lab_supply_catalog_id' => $data['item_type'] === InventoryBatch::ITEM_TYPE_LAB_SUPPLY
                    ? $data['lab_supply_catalog_id']
                    : null,
                'batch_number' => $data['batch_number'],
                'unit_of_measure' => $data['unit_of_measure'] ?? 'UNIT',
                'quantity_received' => $qty,
                'quantity_remaining' => $qty,
                'low_stock_threshold' => $data['low_stock_threshold'] ?? 0,
                'manufacturing_date' => $data['manufacturing_date'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'receiving_reference' => $reference,
                'supplier_name' => $data['supplier_name'] ?? null,
                'storage_location' => $data['storage_location'] ?? null,
                'received_at' => now(),
                'received_by_user_id' => $actor->id,
            ]);

            StockLedgerEntry::create([
                'reference_code' => $reference,
                'warehouse_id' => $warehouse->id,
                'batch_id' => $batch->id,
                'item_type' => $batch->item_type,
                'medicine_catalog_id' => $batch->medicine_catalog_id,
                'lab_supply_catalog_id' => $batch->lab_supply_catalog_id,
                'movement_type' => $movementType,
                'quantity_delta' => $qty,
                'balance_after' => $qty,
                'reason' => $data['reason'] ?? 'Stock receipt',
                'performed_by_user_id' => $actor->id,
                'performed_at' => now(),
            ]);

            return $batch->load(['warehouse', 'medicine', 'labSupply']);
        });
    }

    /**
     * Issue stock using backend-enforced FEFO (First Expired, First Out) with pessimistic row locking.
     *
     * @return array{reference_code: string, is_cross_facility_emergency: bool, allocations: array<int, array<string, mixed>>, total_issued: float}
     */
    public function issueFefo(array $data, UserAccount $actor): array
    {
        return DB::transaction(function () use ($data, $actor): array {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);
            if (! $warehouse->is_active) {
                throw ValidationException::withMessages([
                    'warehouse_id' => ['Cannot issue stock from an inactive warehouse.'],
                ]);
            }

            $destFacilityId = array_key_exists('destination_facility_id', $data) && $data['destination_facility_id'] !== null
                ? (int) $data['destination_facility_id']
                : $warehouse->facility_id;

            if (! empty($data['destination_department_id'])) {
                $dept = FacilityDepartment::findOrFail($data['destination_department_id']);
                if ($destFacilityId === null || $dept->facility_id !== $destFacilityId) {
                    throw ValidationException::withMessages([
                        'destination_department_id' => ['Destination department does not belong to the destination facility.'],
                    ]);
                }
            }

            $isCrossFacility = $warehouse->facility_id !== null
                && $destFacilityId !== null
                && $destFacilityId !== $warehouse->facility_id;
            $allowCrossFacilityEmergency = (bool) ($data['allow_cross_facility_emergency'] ?? false);

            if ($isCrossFacility) {
                if (! $allowCrossFacilityEmergency) {
                    throw ValidationException::withMessages([
                        'destination_facility_id' => ['Cross-facility stock movements must use the explicit warehouse-transfer workflow unless authorized as an emergency direct issue.'],
                    ]);
                }
                if (! $actor->hasRole(UserAccount::ROLE_SYSTEM_ADMIN) || empty(trim((string) ($data['reason'] ?? '')))) {
                    throw ValidationException::withMessages([
                        'allow_cross_facility_emergency' => ['Cross-facility emergency direct issue requires SYSTEM_ADMIN role and a documented reason.'],
                    ]);
                }
            }

            $allowExpired = (bool) ($data['allow_expired_exception'] ?? false);
            if ($allowExpired && (! $actor->hasRole(UserAccount::ROLE_SYSTEM_ADMIN) || empty(trim((string) ($data['reason'] ?? ''))))) {
                throw ValidationException::withMessages([
                    'allow_expired_exception' => ['Exceptional expired stock issue requires SYSTEM_ADMIN role and a documented reason.'],
                ]);
            }

            $itemType = $data['item_type'];
            $catalogCol = $itemType === InventoryBatch::ITEM_TYPE_MEDICINE
                ? 'medicine_catalog_id'
                : 'lab_supply_catalog_id';
            $catalogId = (int) $data[$catalogCol];

            $today = Carbon::today()->toDateString();

            $query = InventoryBatch::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('item_type', $itemType)
                ->where($catalogCol, $catalogId)
                ->where('quantity_remaining', '>', 0);

            if (! $allowExpired) {
                $query->where(function ($q) use ($today): void {
                    $q->whereNull('expiry_date')
                        ->orWhere('expiry_date', '>=', $today);
                });
            }

            // FEFO ordering: earliest non-null expiry date first, non-expiring batches last
            $batches = $query
                ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $requested = round((float) $data['quantity'], 3);
            $available = round((float) $batches->sum('quantity_remaining'), 3);

            if ($available + 0.0001 < $requested) {
                throw ValidationException::withMessages([
                    'quantity' => ["Insufficient eligible non-expired stock. Available: {$available}, requested: {$requested}."],
                ]);
            }

            $remainingToIssue = $requested;
            $reference = $data['reference_code'] ?? ($isCrossFacility ? 'EMRG-' : 'ISS-').strtoupper(Str::random(8));
            $allocations = [];

            foreach ($batches as $batch) {
                if ($remainingToIssue <= 0.0001) {
                    break;
                }

                $batchAvailable = (float) $batch->quantity_remaining;
                $take = min($batchAvailable, $remainingToIssue);
                $newBalance = round($batchAvailable - $take, 3);

                $batch->quantity_remaining = $newBalance;
                $batch->save();

                $isExpiredBatch = $batch->expiry_date !== null && $batch->expiry_date->toDateString() < $today;
                $baseReason = trim((string) ($data['reason'] ?? '')) ?: 'FEFO stock issue';
                $ledgerReason = $isCrossFacility
                    ? "Cross-facility emergency issue (Facility #{$warehouse->facility_id} -> #{$destFacilityId}): {$baseReason}"
                    : $baseReason;

                $ledger = StockLedgerEntry::create([
                    'reference_code' => $reference,
                    'warehouse_id' => $warehouse->id,
                    'batch_id' => $batch->id,
                    'item_type' => $batch->item_type,
                    'medicine_catalog_id' => $batch->medicine_catalog_id,
                    'lab_supply_catalog_id' => $batch->lab_supply_catalog_id,
                    'movement_type' => StockLedgerEntry::TYPE_ISSUE,
                    'quantity_delta' => -$take,
                    'balance_after' => $newBalance,
                    'destination_facility_id' => $destFacilityId,
                    'destination_department_id' => $data['destination_department_id'] ?? null,
                    'reason' => mb_substr($ledgerReason, 0, 255),
                    'is_exceptional_expired_issue' => $isExpiredBatch,
                    'performed_by_user_id' => $actor->id,
                    'performed_at' => now(),
                ]);

                $allocations[] = [
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'expiry_date' => $batch->expiry_date?->toDateString(),
                    'quantity_issued' => $take,
                    'balance_after' => $newBalance,
                    'ledger_entry_id' => $ledger->id,
                ];

                $remainingToIssue = round($remainingToIssue - $take, 3);
            }

            return [
                'reference_code' => $reference,
                'is_cross_facility_emergency' => $isCrossFacility,
                'source_facility_id' => $warehouse->facility_id,
                'destination_facility_id' => $destFacilityId,
                'total_issued' => $requested,
                'allocations' => $allocations,
            ];
        });
    }

    /**
     * Record a batch-level return, adjustment, loss/damage, or expiry disposal inside a locked transaction.
     */
    public function recordBatchMovement(
        InventoryBatch $batch,
        string $movementType,
        float $quantity,
        array $meta,
        UserAccount $actor
    ): StockLedgerEntry {
        return DB::transaction(function () use ($batch, $movementType, $quantity, $meta, $actor): StockLedgerEntry {
            /** @var InventoryBatch $locked */
            $locked = InventoryBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            if ($movementType !== StockLedgerEntry::TYPE_ADJUSTMENT && $quantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => ['Quantity must be greater than zero for this movement type.'],
                ]);
            }

            if ($movementType === StockLedgerEntry::TYPE_RETURN) {
                $returnQty = round($quantity, 3);

                // Locking current-read over batch ISSUE and RETURN history guarantees concurrency safety under REPEATABLE READ.
                $ledgerHistory = StockLedgerEntry::query()
                    ->where('batch_id', $locked->id)
                    ->whereIn('movement_type', [
                        StockLedgerEntry::TYPE_ISSUE,
                        StockLedgerEntry::TYPE_RETURN,
                    ])
                    ->lockForUpdate()
                    ->get(['movement_type', 'quantity_delta']);

                $totalIssued = round((float) $ledgerHistory
                    ->where('movement_type', StockLedgerEntry::TYPE_ISSUE)
                    ->sum(static fn (StockLedgerEntry $e): float => abs((float) $e->quantity_delta)), 3);

                $totalReturned = round((float) $ledgerHistory
                    ->where('movement_type', StockLedgerEntry::TYPE_RETURN)
                    ->sum(static fn (StockLedgerEntry $e): float => (float) $e->quantity_delta), 3);

                $eligibleToReturn = round(max(0.0, $totalIssued - $totalReturned), 3);

                if ($returnQty > $eligibleToReturn + 0.0001) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Return quantity ({$returnQty}) exceeds eligible previously issued unreturned balance ({$eligibleToReturn}) for batch {$locked->batch_number}."],
                    ]);
                }

                $delta = $returnQty;
            } else {
                $delta = match ($movementType) {
                    StockLedgerEntry::TYPE_LOSS_DAMAGE, StockLedgerEntry::TYPE_EXPIRY_DISPOSAL => -round(abs($quantity), 3),
                    StockLedgerEntry::TYPE_ADJUSTMENT => round($quantity, 3),
                    default => throw ValidationException::withMessages([
                        'movement_type' => ["Unsupported batch movement type: {$movementType}"],
                    ]),
                };
            }

            $newBalance = round((float) $locked->quantity_remaining + $delta, 3);
            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'quantity' => ['Insufficient remaining batch stock for this movement.'],
                ]);
            }

            $locked->quantity_remaining = $newBalance;
            $locked->save();

            $reference = $meta['reference_code'] ?? ('MOV-'.strtoupper(Str::random(8)));

            return StockLedgerEntry::create([
                'reference_code' => $reference,
                'warehouse_id' => $locked->warehouse_id,
                'batch_id' => $locked->id,
                'item_type' => $locked->item_type,
                'medicine_catalog_id' => $locked->medicine_catalog_id,
                'lab_supply_catalog_id' => $locked->lab_supply_catalog_id,
                'movement_type' => $movementType,
                'quantity_delta' => $delta,
                'balance_after' => $newBalance,
                'reason' => $meta['reason'] ?? null,
                'performed_by_user_id' => $actor->id,
                'performed_at' => now(),
            ]);
        });
    }
}
