<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreFacilityDepartmentRequest;
use App\Http\Requests\Api\V1\UpdateFacilityDepartmentRequest;
use App\Models\FacilityDepartment;
use App\Models\HealthFacility;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacilityDepartmentController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', FacilityDepartment::class);

        $departments = $facility->facilityDepartments()
            ->with('departmentCatalog')
            ->get()
            ->sortBy(fn (FacilityDepartment $fd) => $fd->departmentCatalog?->sort_order ?? 999)
            ->values();

        return $this->successResponse($departments);
    }

    public function store(StoreFacilityDepartmentRequest $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'manage', [FacilityDepartment::class, $facility]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $department = DB::transaction(function () use ($facility, $validated, $user, $request): FacilityDepartment {
            $department = FacilityDepartment::create([
                ...$validated,
                'facility_id' => $facility->id,
                'is_active' => $validated['is_active'] ?? true,
                'is_public_visible' => $validated['is_public_visible'] ?? true,
            ]);

            $this->auditLogger->log(
                'FACILITY_DEPARTMENT_ADDED',
                $user->id,
                'facility_departments',
                (string) $department->id,
                [
                    'facility_id' => $facility->id,
                    'department_catalog_id' => $department->department_catalog_id,
                ],
                $request
            );

            return $department->load('departmentCatalog');
        });

        return $this->successResponse($department, 201);
    }

    public function update(
        UpdateFacilityDepartmentRequest $request,
        HealthFacility $facility,
        FacilityDepartment $facilityDepartment
    ): JsonResponse {
        $this->assertBelongsToFacility($facilityDepartment->facility_id, $facility->id);
        $this->authorizeUser($request, 'manage', [FacilityDepartment::class, $facility, $facilityDepartment]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($facility, $facilityDepartment, $validated, $user, $request): FacilityDepartment {
            $facilityDepartment->update($validated);

            $this->auditLogger->log(
                'FACILITY_DEPARTMENT_UPDATED',
                $user->id,
                'facility_departments',
                (string) $facilityDepartment->id,
                [
                    'facility_id' => $facility->id,
                    'changed_fields' => array_keys($validated),
                ],
                $request
            );

            return $facilityDepartment->fresh('departmentCatalog');
        });

        return $this->successResponse($updated);
    }

    public function destroy(
        Request $request,
        HealthFacility $facility,
        FacilityDepartment $facilityDepartment
    ): JsonResponse {
        $this->assertBelongsToFacility($facilityDepartment->facility_id, $facility->id);
        $this->authorizeUser($request, 'delete', [FacilityDepartment::class, $facility, $facilityDepartment]);
        $user = $this->authUser($request);

        $hasReferences = $facilityDepartment->staffAssignments()->exists()
            || $facilityDepartment->equipment()->exists()
            || $facilityDepartment->needs()->exists();

        if ($hasReferences) {
            return $this->errorResponse(
                'DEPARTMENT_IN_USE',
                'Cannot remove a facility department referenced by staff assignments, equipment, or needs. Deactivate it instead.',
                409
            );
        }

        DB::transaction(function () use ($facility, $facilityDepartment, $user, $request): void {
            $deptId = (string) $facilityDepartment->id;
            $catalogId = $facilityDepartment->department_catalog_id;
            $facilityDepartment->delete();

            $this->auditLogger->log(
                'FACILITY_DEPARTMENT_REMOVED',
                $user->id,
                'facility_departments',
                $deptId,
                ['facility_id' => $facility->id, 'department_catalog_id' => $catalogId],
                $request
            );
        });

        return $this->successResponse(['message' => 'Facility department removed successfully.']);
    }
}
