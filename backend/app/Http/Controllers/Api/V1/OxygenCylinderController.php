<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OxygenCylinder;
use App\Models\OxygenCylinderMovement;
use App\Services\AuditLogger;
use App\Services\OxygenCylinderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OxygenCylinderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', OxygenCylinder::class);

        $query = OxygenCylinder::query()
            ->with([
                'facility:id,code,name_ar,name_en',
                'warehouse:id,code,name_ar,name_en',
                'department:id,facility_id,department_catalog_id',
                'department.departmentCatalog:id,code,name_ar,name_en',
            ]);

        if ($request->filled('facility_id')) {
            $query->where('facility_id', (int) $request->query('facility_id'));
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', (int) $request->query('warehouse_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->query('q')).'%';
            $query->where(function ($sub) use ($q): void {
                $sub->where('serial_number', 'like', $q)
                    ->orWhere('current_location_note', 'like', $q);
            });
        }

        $summaryBase = OxygenCylinder::query();
        if ($request->filled('facility_id')) {
            $summaryBase->where('facility_id', (int) $request->query('facility_id'));
        }

        $countsByStatus = (clone $summaryBase)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        $paginator = $query->orderBy('id', 'desc')->paginate($this->perPage($request));

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'summary' => [
                'full' => (int) ($countsByStatus[OxygenCylinder::STATUS_FULL] ?? 0),
                'empty' => (int) ($countsByStatus[OxygenCylinder::STATUS_EMPTY] ?? 0),
                'in_use' => (int) ($countsByStatus[OxygenCylinder::STATUS_IN_USE] ?? 0),
                'maintenance' => (int) ($countsByStatus[OxygenCylinder::STATUS_MAINTENANCE] ?? 0),
                'damaged' => (int) ($countsByStatus[OxygenCylinder::STATUS_DAMAGED] ?? 0),
                'withdrawn' => (int) ($countsByStatus[OxygenCylinder::STATUS_WITHDRAWN] ?? 0),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(Request $request, OxygenCylinderService $oxygenService, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'create', OxygenCylinder::class);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:health_facilities,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'facility_department_id' => ['nullable', 'integer', 'exists:facility_departments,id'],
            'serial_number' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:oxygen_cylinders,serial_number'],
            'capacity_liters' => ['required', 'numeric', 'gt:0'],
            'gas_type' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', Rule::in([OxygenCylinder::STATUS_FULL, OxygenCylinder::STATUS_EMPTY])],
            'current_location_note' => ['nullable', 'string', 'max:160'],
            'last_inspected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $cylinder = DB::transaction(function () use ($oxygenService, $auditLogger, $validated, $actor, $request): OxygenCylinder {
            $cylinder = $oxygenService->register($validated, $actor);

            $auditLogger->log(
                'OXYGEN_CYLINDER_REGISTERED',
                $actor->id,
                'oxygen_cylinders',
                (string) $cylinder->id,
                [
                    'serial_number' => $cylinder->serial_number,
                    'facility_id' => $cylinder->facility_id,
                    'status' => $cylinder->status,
                ],
                $request
            );

            return $cylinder;
        });

        return $this->successResponse($cylinder, 201);
    }

    public function show(Request $request, OxygenCylinder $cylinder): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', OxygenCylinder::class);

        $cylinder->load([
            'facility:id,code,name_ar,name_en',
            'warehouse:id,code,name_ar,name_en',
            'department.departmentCatalog:id,code,name_ar,name_en',
            'movements' => fn ($q) => $q->with([
                'fromFacility:id,code,name_ar,name_en',
                'toFacility:id,code,name_ar,name_en',
                'performedBy:id,full_name,role',
            ])->orderBy('id', 'desc'),
        ]);

        return $this->successResponse($cylinder);
    }

    public function transition(
        Request $request,
        OxygenCylinder $cylinder,
        OxygenCylinderService $oxygenService,
        AuditLogger $auditLogger
    ): JsonResponse {
        $toStatusRule = $request->input('movement_type') === OxygenCylinderMovement::TYPE_RETURN
            ? Rule::in(OxygenCylinder::RETURN_ALLOWED_STATUSES)
            : Rule::in(OxygenCylinder::STATUSES);

        $validated = $request->validate([
            'movement_type' => ['required', 'string', Rule::in(array_diff(
                OxygenCylinderMovement::MOVEMENT_TYPES,
                [OxygenCylinderMovement::TYPE_RECEIVE]
            ))],
            'to_status' => ['nullable', 'string', $toStatusRule],
            'to_facility_id' => ['nullable', 'integer', 'exists:health_facilities,id'],
            'to_department_id' => ['nullable', 'integer', 'exists:facility_departments,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'current_location_note' => ['nullable', 'string', 'max:160'],
            'pressure_bar' => ['nullable', 'numeric', 'min:0'],
            'volume_liters' => ['nullable', 'numeric', 'min:0'],
            'reference_code' => ['nullable', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['movement_type'] === OxygenCylinderMovement::TYPE_ADJUSTMENT) {
            $this->authorizeUser($request, 'adjust', $cylinder);
        } else {
            $this->authorizeUser($request, 'operate', $cylinder);
        }

        $actor = $this->authUser($request);
        $updated = DB::transaction(function () use ($oxygenService, $auditLogger, $cylinder, $validated, $actor, $request): OxygenCylinder {
            $updated = $oxygenService->transition($cylinder, $validated, $actor);

            $auditLogger->log(
                'OXYGEN_CYLINDER_MOVEMENT',
                $actor->id,
                'oxygen_cylinders',
                (string) $updated->id,
                [
                    'serial_number' => $updated->serial_number,
                    'movement_type' => $validated['movement_type'],
                    'status' => $updated->status,
                    'facility_id' => $updated->facility_id,
                ],
                $request
            );

            return $updated;
        });

        return $this->successResponse($updated);
    }
}
