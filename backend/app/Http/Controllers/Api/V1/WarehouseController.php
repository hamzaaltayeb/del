<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FacilityDepartment;
use App\Models\InventoryBatch;
use App\Models\StockLedgerEntry;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', Warehouse::class);

        $query = Warehouse::query()->with(['facility:id,code,name_ar,name_en', 'locality:id,code,name_ar,name_en']);

        if ($request->filled('facility_id')) {
            $query->where('facility_id', (int) $request->query('facility_id'));
        }
        if ($request->filled('warehouse_type')) {
            $query->where('warehouse_type', (string) $request->query('warehouse_type'));
        }
        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }
        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->query('q')).'%';
            $query->where(function ($sub) use ($q): void {
                $sub->where('code', 'like', $q)
                    ->orWhere('name_ar', 'like', $q)
                    ->orWhere('name_en', 'like', $q);
            });
        }

        $paginator = $query->orderBy('id', 'desc')->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function store(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'create', Warehouse::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:warehouses,code'],
            'name_ar' => ['required', 'string', 'max:180'],
            'name_en' => ['nullable', 'string', 'max:180'],
            'warehouse_type' => ['required', 'string', Rule::in(Warehouse::TYPES)],
            'facility_id' => ['nullable', 'integer', 'exists:health_facilities,id'],
            'locality_id' => ['nullable', 'integer', 'exists:localities,id'],
            'facility_department_id' => ['nullable', 'integer', 'exists:facility_departments,id'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! empty($validated['facility_department_id'])) {
            $dept = FacilityDepartment::findOrFail($validated['facility_department_id']);
            if (empty($validated['facility_id']) || $dept->facility_id !== (int) $validated['facility_id']) {
                return $this->errorResponse('VALIDATION_ERROR', 'Department must belong to the selected facility.', 422, [
                    'facility_department_id' => ['Department does not belong to the selected facility.'],
                ]);
            }
        }

        $warehouse = DB::transaction(function () use ($validated, $actor, $auditLogger, $request): Warehouse {
            $warehouse = Warehouse::create([
                ...$validated,
                'is_active' => $validated['is_active'] ?? true,
                'created_by_user_id' => $actor->id,
                'updated_by_user_id' => $actor->id,
            ]);

            $auditLogger->log(
                'WAREHOUSE_CREATED',
                $actor->id,
                'warehouses',
                (string) $warehouse->id,
                ['code' => $warehouse->code, 'warehouse_type' => $warehouse->warehouse_type],
                $request
            );

            return $warehouse->load(['facility:id,code,name_ar,name_en', 'locality:id,code,name_ar,name_en']);
        });

        return $this->successResponse($warehouse, 201);
    }

    public function show(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeUser($request, 'view', $warehouse);

        $warehouse->load(['facility:id,code,name_ar,name_en', 'locality:id,code,name_ar,name_en']);

        $batchTotal = (float) InventoryBatch::where('warehouse_id', $warehouse->id)->sum('quantity_remaining');
        $ledgerSum = (float) StockLedgerEntry::where('warehouse_id', $warehouse->id)->sum('quantity_delta');

        return $this->successResponse([
            'warehouse' => $warehouse,
            'stock_reconciliation' => [
                'batch_remaining_total' => $batchTotal,
                'ledger_delta_total' => $ledgerSum,
                'is_consistent' => abs($batchTotal - $ledgerSum) < 0.001,
            ],
        ]);
    }

    public function update(Request $request, Warehouse $warehouse, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'update', $warehouse);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'name_ar' => ['sometimes', 'string', 'max:180'],
            'name_en' => ['nullable', 'string', 'max:180'],
            'warehouse_type' => ['sometimes', 'string', Rule::in(Warehouse::TYPES)],
            'locality_id' => ['nullable', 'integer', 'exists:localities,id'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = DB::transaction(function () use ($warehouse, $validated, $actor, $auditLogger, $request): Warehouse {
            $warehouse->update([
                ...$validated,
                'updated_by_user_id' => $actor->id,
            ]);

            $auditLogger->log(
                'WAREHOUSE_UPDATED',
                $actor->id,
                'warehouses',
                (string) $warehouse->id,
                ['code' => $warehouse->code],
                $request
            );

            return $warehouse->fresh(['facility:id,code,name_ar,name_en', 'locality:id,code,name_ar,name_en']);
        });

        return $this->successResponse($updated);
    }

    public function destroy(Request $request, Warehouse $warehouse, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'delete', $warehouse);
        $actor = $this->authUser($request);

        $deleted = DB::transaction(function () use ($warehouse, $actor, $auditLogger, $request): bool {
            /** @var Warehouse $locked */
            $locked = Warehouse::whereKey($warehouse->id)->lockForUpdate()->firstOrFail();

            $hasHistory = InventoryBatch::where('warehouse_id', $locked->id)->exists()
                || WarehouseTransfer::where('source_warehouse_id', $locked->id)
                    ->orWhere('destination_warehouse_id', $locked->id)
                    ->exists();

            if ($hasHistory) {
                return false;
            }

            $id = (string) $locked->id;
            $code = $locked->code;
            $locked->delete();

            $auditLogger->log(
                'WAREHOUSE_DELETED',
                $actor->id,
                'warehouses',
                $id,
                ['code' => $code],
                $request
            );

            return true;
        });

        if (! $deleted) {
            return $this->errorResponse(
                'WAREHOUSE_HAS_HISTORY',
                'Cannot delete a warehouse that has stock batches or transfer history. Deactivate it instead.',
                409
            );
        }

        return $this->successResponse(['deleted' => true]);
    }
}
