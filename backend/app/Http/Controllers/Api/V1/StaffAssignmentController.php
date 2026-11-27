<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EndStaffAssignmentRequest;
use App\Http\Requests\Api\V1\StoreStaffAssignmentRequest;
use App\Http\Requests\Api\V1\UpdateStaffAssignmentRequest;
use App\Models\StaffAssignment;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffAssignmentController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', StaffAssignment::class);

        $query = StaffAssignment::query()
            ->with([
                'staffMember:id,employee_code,full_name_ar,full_name_en,cadre_category,employment_status',
                'facility:id,code,name_ar,name_en',
                'facilityDepartment.departmentCatalog',
            ]);

        if ($facilityId = $request->query('facility_id')) {
            $query->where('facility_id', (int) $facilityId);
        }

        if ($staffId = $request->query('staff_member_id')) {
            $query->where('staff_member_id', (int) $staffId);
        }

        if ($deptId = $request->query('facility_department_id')) {
            $query->where('facility_department_id', (int) $deptId);
        }

        if ($request->query('is_current') !== null && $request->query('is_current') !== '') {
            $query->where('is_current', filter_var($request->query('is_current'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($status = $request->query('status')) {
            $query->where('status', (string) $status);
        }

        $paginator = $query
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function store(StoreStaffAssignmentRequest $request): JsonResponse
    {
        $this->authorizeUser($request, 'create', StaffAssignment::class);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $hasEndDate = ! empty($validated['end_date']);

        $assignment = DB::transaction(function () use ($validated, $hasEndDate, $user, $request): StaffAssignment {
            $assignment = StaffAssignment::create([
                ...$validated,
                'is_current' => ! $hasEndDate,
                'status' => $hasEndDate ? StaffAssignment::STATUS_COMPLETED : StaffAssignment::STATUS_ACTIVE,
                'assigned_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'STAFF_ASSIGNMENT_CREATED',
                $user->id,
                'staff_assignments',
                (string) $assignment->id,
                [
                    'staff_member_id' => $assignment->staff_member_id,
                    'facility_id' => $assignment->facility_id,
                    'facility_department_id' => $assignment->facility_department_id,
                ],
                $request
            );

            return $assignment->load([
                'staffMember:id,employee_code,full_name_ar,full_name_en,cadre_category,employment_status',
                'facility:id,code,name_ar,name_en',
                'facilityDepartment.departmentCatalog',
            ]);
        });

        return $this->successResponse($assignment, 201);
    }

    public function update(UpdateStaffAssignmentRequest $request, StaffAssignment $staffAssignment): JsonResponse
    {
        $this->authorizeUser($request, 'update', $staffAssignment);

        if (! $staffAssignment->is_current || $staffAssignment->status !== StaffAssignment::STATUS_ACTIVE) {
            return $this->errorResponse(
                'ASSIGNMENT_HISTORY_LOCKED',
                'Completed or ended assignments are historical records and cannot be modified.',
                409
            );
        }

        $user = $this->authUser($request);
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($staffAssignment, $validated, $user, $request): StaffAssignment {
            $staffAssignment->update($validated);

            $this->auditLogger->log(
                'STAFF_ASSIGNMENT_UPDATED',
                $user->id,
                'staff_assignments',
                (string) $staffAssignment->id,
                ['changed_fields' => array_keys($validated)],
                $request
            );

            return $staffAssignment->fresh([
                'staffMember:id,employee_code,full_name_ar,full_name_en,cadre_category,employment_status',
                'facility:id,code,name_ar,name_en',
                'facilityDepartment.departmentCatalog',
            ]);
        });

        return $this->successResponse($updated);
    }

    public function end(EndStaffAssignmentRequest $request, StaffAssignment $staffAssignment): JsonResponse
    {
        $this->authorizeUser($request, 'end', $staffAssignment);

        if (! $staffAssignment->is_current) {
            return $this->errorResponse(
                'ASSIGNMENT_ALREADY_ENDED',
                'This assignment has already been closed.',
                409
            );
        }

        $user = $this->authUser($request);
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($staffAssignment, $validated, $user, $request): StaffAssignment {
            $staffAssignment->update([
                'end_date' => $validated['end_date'],
                'status' => $validated['status'],
                'is_current' => false,
                'notes' => $validated['notes'] ?? $staffAssignment->notes,
            ]);

            $this->auditLogger->log(
                'STAFF_ASSIGNMENT_ENDED',
                $user->id,
                'staff_assignments',
                (string) $staffAssignment->id,
                [
                    'end_date' => $validated['end_date'],
                    'status' => $validated['status'],
                ],
                $request
            );

            return $staffAssignment->fresh([
                'staffMember:id,employee_code,full_name_ar,full_name_en,cadre_category,employment_status',
                'facility:id,code,name_ar,name_en',
                'facilityDepartment.departmentCatalog',
            ]);
        });

        return $this->successResponse($updated);
    }
}
