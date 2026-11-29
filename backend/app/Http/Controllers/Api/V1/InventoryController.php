<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryBatch;
use App\Models\LabSupplyCatalog;
use App\Models\MedicineCatalog;
use App\Models\StockLedgerEntry;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function batches(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', InventoryBatch::class);

        $query = InventoryBatch::query()
            ->with([
                'warehouse:id,code,name_ar,name_en,warehouse_type,facility_id',
                'warehouse.facility:id,code,name_ar,name_en',
                'medicine:id,code,generic_name_ar,generic_name_en,dosage_form,strength',
                'labSupply:id,code,name_ar,name_en,category,unit_of_measure',
            ]);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', (int) $request->query('warehouse_id'));
        }
        if ($request->filled('facility_id')) {
            $facilityId = (int) $request->query('facility_id');
            $query->whereHas('warehouse', fn ($q) => $q->where('facility_id', $facilityId));
        }
        if ($request->filled('item_type')) {
            $query->where('item_type', (string) $request->query('item_type'));
        }
        if ($request->filled('medicine_catalog_id')) {
            $query->where('medicine_catalog_id', (int) $request->query('medicine_catalog_id'));
        }
        if ($request->filled('lab_supply_catalog_id')) {
            $query->where('lab_supply_catalog_id', (int) $request->query('lab_supply_catalog_id'));
        }
        if ($request->filled('expiry_status')) {
            $today = Carbon::today()->toDateString();
            $near = Carbon::today()->addDays(90)->toDateString();
            $status = (string) $request->query('expiry_status');
            if ($status === 'EXPIRED') {
                $query->whereNotNull('expiry_date')->where('expiry_date', '<', $today);
            } elseif ($status === 'NEAR_EXPIRY') {
                $query->whereNotNull('expiry_date')->whereBetween('expiry_date', [$today, $near]);
            } elseif ($status === 'VALID') {
                $query->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today));
            }
        }
        if ($request->boolean('low_stock_only')) {
            $query->where('low_stock_threshold', '>', 0)
                ->whereColumn('quantity_remaining', '<=', 'low_stock_threshold');
        }
        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->query('q')).'%';
            $query->where(function ($sub) use ($q): void {
                $sub->where('batch_number', 'like', $q)
                    ->orWhere('receiving_reference', 'like', $q)
                    ->orWhereHas('medicine', fn ($mq) => $mq->where('generic_name_ar', 'like', $q)->orWhere('generic_name_en', 'like', $q)->orWhere('code', 'like', $q))
                    ->orWhereHas('labSupply', fn ($lq) => $lq->where('name_ar', 'like', $q)->orWhere('name_en', 'like', $q)->orWhere('code', 'like', $q));
            });
        }

        // Order FEFO-friendly: non-expired earliest expiry first
        $paginator = $query
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'desc')
            ->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function alerts(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', InventoryBatch::class);

        $days = min(365, max(1, (int) $request->query('days', 90)));
        $today = Carbon::today()->toDateString();
        $nearCutoff = Carbon::today()->addDays($days)->toDateString();

        $base = InventoryBatch::query()->with(['warehouse:id,code,name_ar,name_en,facility_id', 'medicine:id,code,generic_name_ar,generic_name_en', 'labSupply:id,code,name_ar,name_en']);

        if ($request->filled('warehouse_id')) {
            $base->where('warehouse_id', (int) $request->query('warehouse_id'));
        }
        if ($request->filled('item_type')) {
            $base->where('item_type', (string) $request->query('item_type'));
        }

        $expiredBase   = (clone $base)->where('quantity_remaining', '>', 0)->whereNotNull('expiry_date')->where('expiry_date', '<', $today);
        $nearExpiryBase = (clone $base)->where('quantity_remaining', '>', 0)->whereNotNull('expiry_date')->whereBetween('expiry_date', [$today, $nearCutoff]);
        $lowStockBase  = (clone $base)->where('quantity_remaining', '>', 0)->where('low_stock_threshold', '>', 0)->whereColumn('quantity_remaining', '<=', 'low_stock_threshold');
        $zeroStockBase = (clone $base)->where('quantity_remaining', '=', 0);

        $expiredCount   = (clone $expiredBase)->count();
        $nearExpiryCount = (clone $nearExpiryBase)->count();
        $lowStockCount  = (clone $lowStockBase)->count();
        $zeroStockCount = (clone $zeroStockBase)->count();

        $expired   = $expiredBase->orderBy('expiry_date')->limit(50)->get();
        $nearExpiry = $nearExpiryBase->orderBy('expiry_date')->limit(50)->get();
        $lowStock  = $lowStockBase->limit(50)->get();
        $zeroStock = $zeroStockBase->limit(50)->get();

        return $this->successResponse([
            'days_window' => $days,
            'counts' => [
                'expired'    => $expiredCount,
                'near_expiry' => $nearExpiryCount,
                'low_stock'  => $lowStockCount,
                'zero_stock' => $zeroStockCount,
            ],
            'expired'    => $expired,
            'near_expiry' => $nearExpiry,
            'low_stock'  => $lowStock,
            'zero_stock' => $zeroStock,
        ]);
    }

    public function receive(Request $request, InventoryService $inventoryService, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'receive', InventoryBatch::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'item_type' => ['required', 'string', Rule::in(InventoryBatch::ITEM_TYPES)],
            'medicine_catalog_id' => ['required_if:item_type,MEDICINE', 'nullable', 'integer', 'exists:medicine_catalog,id'],
            'lab_supply_catalog_id' => ['required_if:item_type,LAB_SUPPLY', 'nullable', 'integer', 'exists:lab_supply_catalog,id'],
            'batch_number' => ['required', 'string', 'max:80'],
            'unit_of_measure' => ['nullable', 'string', 'max:40'],
            'quantity_received' => ['required', 'numeric', 'gt:0'],
            'low_stock_threshold' => ['nullable', 'numeric', 'min:0'],
            'manufacturing_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:manufacturing_date'],
            'receiving_reference' => ['nullable', 'string', 'max:80'],
            'supplier_name' => ['nullable', 'string', 'max:160'],
            'storage_location' => ['nullable', 'string', 'max:120'],
            'movement_type' => ['nullable', 'string', Rule::in([StockLedgerEntry::TYPE_RECEIPT, StockLedgerEntry::TYPE_OPENING_BALANCE])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        // Prevent duplicate batch for same item in same warehouse
        $dupQuery = InventoryBatch::where('warehouse_id', $validated['warehouse_id'])
            ->where('batch_number', $validated['batch_number']);
        if ($validated['item_type'] === InventoryBatch::ITEM_TYPE_MEDICINE) {
            $dupQuery->where('medicine_catalog_id', $validated['medicine_catalog_id']);
        } else {
            $dupQuery->where('lab_supply_catalog_id', $validated['lab_supply_catalog_id']);
        }
        if ($dupQuery->exists()) {
            return $this->duplicateBatchResponse();
        }

        try {
            $batch = DB::transaction(function () use ($inventoryService, $auditLogger, $validated, $actor, $request) {
                $batch = $inventoryService->receiveBatch($validated, $actor);

                $auditLogger->log(
                    'STOCK_BATCH_RECEIVED',
                    $actor->id,
                    'inventory_batches',
                    (string) $batch->id,
                    [
                        'warehouse_id' => $batch->warehouse_id,
                        'item_type' => $batch->item_type,
                        'batch_number' => $batch->batch_number,
                        'quantity_received' => (float) $batch->quantity_received,
                    ],
                    $request
                );

                return $batch;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->duplicateBatchResponse();
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                return $this->duplicateBatchResponse();
            }

            throw $e;
        }

        return $this->successResponse($batch, 201);
    }

    public function issueFefo(Request $request, InventoryService $inventoryService, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'issue', InventoryBatch::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'item_type' => ['required', 'string', Rule::in(InventoryBatch::ITEM_TYPES)],
            'medicine_catalog_id' => ['required_if:item_type,MEDICINE', 'nullable', 'integer', 'exists:medicine_catalog,id'],
            'lab_supply_catalog_id' => ['required_if:item_type,LAB_SUPPLY', 'nullable', 'integer', 'exists:lab_supply_catalog,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'destination_facility_id' => ['nullable', 'integer', 'exists:health_facilities,id'],
            'destination_department_id' => ['nullable', 'integer', 'exists:facility_departments,id'],
            'reference_code' => ['nullable', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:255'],
            'allow_expired_exception' => ['sometimes', 'boolean'],
            'allow_cross_facility_emergency' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['allow_cross_facility_emergency'])) {
            $this->authorizeUser($request, 'issueCrossFacilityEmergency', InventoryBatch::class);
        }

        $result = DB::transaction(function () use ($inventoryService, $auditLogger, $validated, $actor, $request): array {
            $result = $inventoryService->issueFefo($validated, $actor);

            $auditLogger->log(
                'STOCK_ISSUED_FEFO',
                $actor->id,
                'warehouses',
                (string) $validated['warehouse_id'],
                [
                    'reference_code' => $result['reference_code'],
                    'item_type' => $validated['item_type'],
                    'total_issued' => $result['total_issued'],
                    'batches_count' => count($result['allocations']),
                    'is_cross_facility_emergency' => $result['is_cross_facility_emergency'],
                ],
                $request
            );

            return $result;
        });

        return $this->successResponse($result, 200);
    }

    private function duplicateBatchResponse(): JsonResponse
    {
        return $this->errorResponse('DUPLICATE_BATCH', 'A batch with this batch number already exists for this item in the selected warehouse.', 422, [
            'batch_number' => ['Duplicate batch number for this item in this warehouse.'],
        ]);
    }

    public function recordMovement(
        Request $request,
        InventoryBatch $batch,
        InventoryService $inventoryService,
        AuditLogger $auditLogger
    ): JsonResponse {
        $validated = $request->validate([
            'movement_type' => ['required', 'string', Rule::in([
                StockLedgerEntry::TYPE_RETURN,
                StockLedgerEntry::TYPE_ADJUSTMENT,
                StockLedgerEntry::TYPE_LOSS_DAMAGE,
                StockLedgerEntry::TYPE_EXPIRY_DISPOSAL,
            ])],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'reason' => ['required', 'string', 'max:255'],
            'reference_code' => ['nullable', 'string', 'max:64'],
        ]);

        if ($validated['movement_type'] === StockLedgerEntry::TYPE_ADJUSTMENT) {
            $this->authorizeUser($request, 'adjust', $batch);
        } else {
            $this->authorizeUser($request, 'recordMovement', $batch);
        }

        $actor = $this->authUser($request);
        $entry = DB::transaction(function () use ($inventoryService, $auditLogger, $batch, $validated, $actor, $request): StockLedgerEntry {
            $entry = $inventoryService->recordBatchMovement(
                $batch,
                $validated['movement_type'],
                (float) $validated['quantity'],
                $validated,
                $actor
            );

            $auditLogger->log(
                'STOCK_MOVEMENT_RECORDED',
                $actor->id,
                'inventory_batches',
                (string) $batch->id,
                [
                    'movement_type' => $entry->movement_type,
                    'quantity_delta' => (float) $entry->quantity_delta,
                    'balance_after' => (float) $entry->balance_after,
                    'reason' => $entry->reason,
                ],
                $request
            );

            return $entry->load(['batch', 'warehouse']);
        });

        return $this->successResponse($entry, 201);
    }

    public function ledger(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', InventoryBatch::class);

        $query = StockLedgerEntry::query()
            ->with([
                'warehouse:id,code,name_ar,name_en',
                'batch:id,batch_number,expiry_date,unit_of_measure',
                'medicine:id,code,generic_name_ar,generic_name_en',
                'labSupply:id,code,name_ar,name_en',
                'destinationFacility:id,code,name_ar,name_en',
                'destinationWarehouse:id,code,name_ar,name_en',
                'performedBy:id,full_name,role',
            ]);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', (int) $request->query('warehouse_id'));
        }
        if ($request->filled('batch_id')) {
            $query->where('batch_id', (int) $request->query('batch_id'));
        }
        if ($request->filled('item_type')) {
            $query->where('item_type', (string) $request->query('item_type'));
        }
        if ($request->filled('movement_type')) {
            $query->where('movement_type', (string) $request->query('movement_type'));
        }
        if ($request->filled('reference_code')) {
            $query->where('reference_code', 'like', '%'.trim((string) $request->query('reference_code')).'%');
        }

        $paginator = $query->orderBy('id', 'desc')->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function labSupplyCatalog(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', InventoryBatch::class);

        $items = LabSupplyCatalog::query()
            ->where('is_published', true)
            ->orderBy('name_en')
            ->get();

        return $this->successResponse($items);
    }

    public function storeLabSupplyCatalog(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'receive', InventoryBatch::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:lab_supply_catalog,code'],
            'name_ar' => ['required', 'string', 'max:180'],
            'name_en' => ['nullable', 'string', 'max:180'],
            'category' => ['required', 'string', Rule::in(LabSupplyCatalog::CATEGORIES)],
            'unit_of_measure' => ['required', 'string', 'max:40'],
        ]);

        $item = DB::transaction(function () use ($validated, $actor, $auditLogger, $request): LabSupplyCatalog {
            $item = LabSupplyCatalog::create([
                ...$validated,
                'is_published' => true,
            ]);

            $auditLogger->log(
                'LAB_SUPPLY_CATALOG_CREATED',
                $actor->id,
                'lab_supply_catalog',
                (string) $item->id,
                ['code' => $item->code],
                $request
            );

            return $item;
        });

        return $this->successResponse($item, 201);
    }

    public function storeMedicineCatalog(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'receive', InventoryBatch::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:medicine_catalog,code'],
            'generic_name_ar' => ['required', 'string', 'max:180'],
            'generic_name_en' => ['required', 'string', 'max:180'],
            'dosage_form' => ['required', 'string', 'max:80'],
            'strength' => ['required', 'string', 'max:60'],
        ]);

        $medicine = DB::transaction(function () use ($validated, $actor, $auditLogger, $request): MedicineCatalog {
            $medicine = MedicineCatalog::create([
                ...$validated,
                'is_published' => true,
            ]);

            $auditLogger->log(
                'MEDICINE_CATALOG_CREATED',
                $actor->id,
                'medicine_catalog',
                (string) $medicine->id,
                ['code' => $medicine->code],
                $request
            );

            return $medicine;
        });

        return $this->successResponse($medicine, 201);
    }
}
