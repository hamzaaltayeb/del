<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryBatch;
use App\Models\WarehouseTransfer;
use App\Services\AuditLogger;
use App\Services\WarehouseTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseTransferController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', InventoryBatch::class);

        $query = WarehouseTransfer::query()
            ->with([
                'sourceWarehouse:id,code,name_ar,name_en,facility_id',
                'destinationWarehouse:id,code,name_ar,name_en,facility_id',
                'items.sourceBatch:id,batch_number,item_type,medicine_catalog_id,lab_supply_catalog_id,expiry_date,unit_of_measure',
                'items.sourceBatch.medicine:id,code,generic_name_ar,generic_name_en',
                'items.sourceBatch.labSupply:id,code,name_ar,name_en',
            ]);

        if ($request->filled('source_warehouse_id')) {
            $query->where('source_warehouse_id', (int) $request->query('source_warehouse_id'));
        }
        if ($request->filled('destination_warehouse_id')) {
            $query->where('destination_warehouse_id', (int) $request->query('destination_warehouse_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $paginator = $query->orderBy('id', 'desc')->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function store(Request $request, WarehouseTransferService $transferService, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'issue', InventoryBatch::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'source_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'destination_warehouse_id' => ['required', 'integer', 'exists:warehouses,id', 'different:source_warehouse_id'],
            'transfer_reference' => ['nullable', 'string', 'max:64', 'unique:warehouse_transfers,transfer_reference'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.source_batch_id' => ['required', 'integer', 'distinct', 'exists:inventory_batches,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $transfer = DB::transaction(function () use ($transferService, $auditLogger, $validated, $actor, $request): WarehouseTransfer {
            $transfer = $transferService->dispatch($validated, $actor);

            $auditLogger->log(
                'TRANSFER_DISPATCHED',
                $actor->id,
                'warehouse_transfers',
                (string) $transfer->id,
                [
                    'transfer_reference' => $transfer->transfer_reference,
                    'source_warehouse_id' => $transfer->source_warehouse_id,
                    'destination_warehouse_id' => $transfer->destination_warehouse_id,
                ],
                $request
            );

            return $transfer;
        });

        return $this->successResponse($transfer, 201);
    }

    public function confirmReceipt(
        Request $request,
        WarehouseTransfer $transfer,
        WarehouseTransferService $transferService,
        AuditLogger $auditLogger
    ): JsonResponse {
        $this->authorizeUser($request, 'receive', InventoryBatch::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'discrepancy_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.transfer_item_id' => ['required', 'integer', 'distinct', 'exists:warehouse_transfer_items,id'],
            'items.*.quantity_received' => ['required', 'numeric', 'min:0'],
            'items.*.discrepancy_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.discrepancy_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = DB::transaction(function () use ($transferService, $auditLogger, $transfer, $validated, $actor, $request): WarehouseTransfer {
            $updated = $transferService->confirmReceipt($transfer, $validated, $actor);

            $auditLogger->log(
                'TRANSFER_RECEIVED',
                $actor->id,
                'warehouse_transfers',
                (string) $updated->id,
                [
                    'transfer_reference' => $updated->transfer_reference,
                    'status' => $updated->status,
                ],
                $request
            );

            return $updated;
        });

        return $this->successResponse($updated);
    }

    public function cancel(
        Request $request,
        WarehouseTransfer $transfer,
        WarehouseTransferService $transferService,
        AuditLogger $auditLogger
    ): JsonResponse {
        $this->authorizeUser($request, 'cancelTransfer', InventoryBatch::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $cancelled = DB::transaction(function () use ($transferService, $auditLogger, $transfer, $validated, $actor, $request): WarehouseTransfer {
            $cancelled = $transferService->cancel($transfer, $validated['reason'], $actor);

            $auditLogger->log(
                'TRANSFER_CANCELLED',
                $actor->id,
                'warehouse_transfers',
                (string) $cancelled->id,
                [
                    'transfer_reference' => $cancelled->transfer_reference,
                    'status' => $cancelled->status,
                    'reason' => $validated['reason'],
                ],
                $request
            );

            return $cancelled;
        });

        return $this->successResponse($cancelled);
    }
}
