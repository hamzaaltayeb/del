<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStaffMemberRequest;
use App\Http\Requests\Api\V1\UpdateStaffMemberRequest;
use App\Models\StaffMember;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffMemberController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', StaffMember::class);

        $query = StaffMember::query()
            ->with('primaryFacility:id,code,name_ar,name_en')
            ->withCount(['assignments as active_assignments_count' => fn ($q) => $q->where('is_current', true)]);

        if ($search = trim((string) $request->query('search', ''))) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like): void {
                $q->where('full_name_ar', 'like', $like)
                    ->orWhere('full_name_en', 'like', $like)
                    ->orWhere('employee_code', 'like', $like)
                    ->orWhere('license_number', 'like', $like);
            });
        }

        if ($cadre = $request->query('cadre_category')) {
            $query->where('cadre_category', (string) $cadre);
        }

        if ($status = $request->query('employment_status')) {
            $query->where('employment_status', (string) $status);
        }

        if ($facilityId = $request->query('facility_id')) {
            $fid = (int) $facilityId;
            $query->where(function ($q) use ($fid): void {
                $q->where('primary_facility_id', $fid)
                    ->orWhereHas('assignments', fn ($aq) => $aq->where('facility_id', $fid));
            });
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function store(StoreStaffMemberRequest $request): JsonResponse
    {
        $this->authorizeUser($request, 'create', StaffMember::class);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $staff = DB::transaction(function () use ($validated, $user, $request): StaffMember {
            $staff = StaffMember::create([
                ...$validated,
                'created_by_user_id' => $user->id,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'STAFF_CREATED',
                $user->id,
                'staff_members',
                (string) $staff->id,
                ['employee_code' => $staff->employee_code, 'cadre_category' => $staff->cadre_category],
                $request
            );

            return $staff->load('primaryFacility:id,code,name_ar,name_en');
        });

        return $this->successResponse($staff, 201);
    }

    public function show(Request $request, StaffMember $staffMember): JsonResponse
    {
        $this->authorizeUser($request, 'view', $staffMember);

        $staffMember->load([
            'primaryFacility:id,code,name_ar,name_en',
            'assignments' => fn ($q) => $q
                ->with([
                    'facility:id,code,name_ar,name_en',
                    'facilityDepartment.departmentCatalog',
                ])
                ->orderByDesc('is_current')
                ->orderByDesc('start_date')
                ->orderByDesc('id'),
        ]);

        return $this->successResponse($staffMember);
    }

    public function update(UpdateStaffMemberRequest $request, StaffMember $staffMember): JsonResponse
    {
        $this->authorizeUser($request, 'update', $staffMember);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($staffMember, $validated, $user, $request): StaffMember {
            $staffMember->update([
                ...$validated,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'STAFF_UPDATED',
                $user->id,
                'staff_members',
                (string) $staffMember->id,
                ['employee_code' => $staffMember->employee_code, 'changed_fields' => array_keys($validated)],
                $request
            );

            return $staffMember->fresh('primaryFacility:id,code,name_ar,name_en');
        });

        return $this->successResponse($updated);
    }

    public function destroy(Request $request, StaffMember $staffMember): JsonResponse
    {
        $this->authorizeUser($request, 'delete', $staffMember);
        $user = $this->authUser($request);

        if ($staffMember->assignments()->exists()) {
            return $this->errorResponse(
                'STAFF_HAS_ASSIGNMENT_HISTORY',
                'Staff members with assignment history cannot be permanently deleted. Set employment_status to ARCHIVED instead.',
                409
            );
        }

        DB::transaction(function () use ($staffMember, $user, $request): void {
            $staffId = (string) $staffMember->id;
            $code = $staffMember->employee_code;
            $staffMember->delete();

            $this->auditLogger->log(
                'STAFF_DELETED',
                $user->id,
                'staff_members',
                $staffId,
                ['employee_code' => $code],
                $request
            );
        });

        return $this->successResponse(['message' => 'Staff record deleted successfully.']);
    }
}
