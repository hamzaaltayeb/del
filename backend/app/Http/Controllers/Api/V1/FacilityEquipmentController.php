<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreFacilityEquipmentRequest;
use App\Http\Requests\Api\V1\UpdateFacilityEquipmentRequest;
use App\Models\FacilityEquipment;
use App\Models\HealthFacility;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacilityEquipmentController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', FacilityEquipment::class);

        $query = $facility->equipment()
            ->with('facilityDepartment.departmentCatalog');

        if ($search = trim((string) $request->query('search', ''))) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like): void {
                $q->where('name_ar', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('asset_code', 'like', $like)
                    ->orWhere('serial_number', 'like', $like);
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', (string) $category);
        }

        if ($condition = $request->query('condition_status')) {
            $query->where('condition_status', (string) $condition);
        }

        if ($deptId = $request->query('facility_department_id')) {
            $query->where('facility_department_id', (int) $deptId);
        }

        $paginator = $query->orderByDesc('id')->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function store(StoreFacilityEquipmentRequest $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'create', [FacilityEquipment::class, $facility]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $equipment = DB::transaction(function () use ($facility, $validated, $user, $request): FacilityEquipment {
            $equipment = FacilityEquipment::create([
                ...$validated,
                'facility_id' => $facility->id,
                'created_by_user_id' => $user->id,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'EQUIPMENT_CREATED',
                $user->id,
                'facility_equipment',
                (string) $equipment->id,
                [
                    'facility_id' => $facility->id,
                    'category' => $equipment->category,
                    'quantity_total' => $equipment->quantity_total,
                ],
                $request
            );

            return $equipment->load('facilityDepartment.departmentCatalog');
        });

        return $this->successResponse($equipment, 201);
    }

    public function update(
        UpdateFacilityEquipmentRequest $request,
        HealthFacility $facility,
        FacilityEquipment $equipment
    ): JsonResponse {
        $this->assertBelongsToFacility($equipment->facility_id, $facility->id);
        $this->authorizeUser($request, 'update', [$equipment, $facility]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($facility, $equipment, $validated, $user, $request): FacilityEquipment {
            $equipment->update([
                ...$validated,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'EQUIPMENT_UPDATED',
                $user->id,
                'facility_equipment',
                (string) $equipment->id,
                ['facility_id' => $facility->id, 'changed_fields' => array_keys($validated)],
                $request
            );

            return $equipment->fresh('facilityDepartment.departmentCatalog');
        });

        return $this->successResponse($updated);
    }

    public function destroy(
        Request $request,
        HealthFacility $facility,
        FacilityEquipment $equipment
    ): JsonResponse {
        $this->assertBelongsToFacility($equipment->facility_id, $facility->id);
        $this->authorizeUser($request, 'delete', [$equipment, $facility]);
        $user = $this->authUser($request);

        DB::transaction(function () use ($facility, $equipment, $user, $request): void {
            $equipId = (string) $equipment->id;
            $assetCode = $equipment->asset_code;
            $equipment->delete();

            $this->auditLogger->log(
                'EQUIPMENT_DELETED',
                $user->id,
                'facility_equipment',
                $equipId,
                ['facility_id' => $facility->id, 'asset_code' => $assetCode],
                $request
            );
        });

        return $this->successResponse(['message' => 'Equipment record deleted successfully.']);
    }
}
