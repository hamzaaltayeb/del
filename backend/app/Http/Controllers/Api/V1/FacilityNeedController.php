<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreFacilityNeedRequest;
use App\Http\Requests\Api\V1\UpdateFacilityNeedRequest;
use App\Models\FacilityNeed;
use App\Models\HealthFacility;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacilityNeedController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', FacilityNeed::class);

        $query = $facility->needs()
            ->with('facilityDepartment.departmentCatalog');

        if ($search = trim((string) $request->query('search', ''))) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like): void {
                $q->where('title_ar', 'like', $like)
                    ->orWhere('title_en', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', (string) $category);
        }

        if ($priority = $request->query('priority')) {
            $query->where('priority', (string) $priority);
        }

        if ($status = $request->query('status')) {
            $query->where('status', (string) $status);
        }

        if ($deptId = $request->query('facility_department_id')) {
            $query->where('facility_department_id', (int) $deptId);
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function store(StoreFacilityNeedRequest $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'create', [FacilityNeed::class, $facility]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $status = $validated['status'] ?? 'OPEN';
        $resolvedAt = $status === 'FULFILLED' ? now() : null;

        $need = DB::transaction(function () use ($facility, $validated, $status, $resolvedAt, $user, $request): FacilityNeed {
            $need = FacilityNeed::create([
                ...$validated,
                'facility_id' => $facility->id,
                'status' => $status,
                'resolved_at' => $resolvedAt,
                'created_by_user_id' => $user->id,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'FACILITY_NEED_CREATED',
                $user->id,
                'facility_needs',
                (string) $need->id,
                [
                    'facility_id' => $facility->id,
                    'category' => $need->category,
                    'priority' => $need->priority,
                ],
                $request
            );

            return $need->load('facilityDepartment.departmentCatalog');
        });

        return $this->successResponse($need, 201);
    }

    public function update(
        UpdateFacilityNeedRequest $request,
        HealthFacility $facility,
        FacilityNeed $need
    ): JsonResponse {
        $this->assertBelongsToFacility($need->facility_id, $facility->id);
        $this->authorizeUser($request, 'update', [$need, $facility]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        if (array_key_exists('status', $validated)) {
            $validated['resolved_at'] = $validated['status'] === 'FULFILLED'
                ? ($need->resolved_at ?? now())
                : null;
        }

        $updated = DB::transaction(function () use ($facility, $need, $validated, $user, $request): FacilityNeed {
            $need->update([
                ...$validated,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'FACILITY_NEED_UPDATED',
                $user->id,
                'facility_needs',
                (string) $need->id,
                ['facility_id' => $facility->id, 'changed_fields' => array_keys($validated)],
                $request
            );

            return $need->fresh('facilityDepartment.departmentCatalog');
        });

        return $this->successResponse($updated);
    }

    public function destroy(
        Request $request,
        HealthFacility $facility,
        FacilityNeed $need
    ): JsonResponse {
        $this->assertBelongsToFacility($need->facility_id, $facility->id);
        $this->authorizeUser($request, 'delete', [$need, $facility]);
        $user = $this->authUser($request);

        DB::transaction(function () use ($facility, $need, $user, $request): void {
            $needId = (string) $need->id;
            $category = $need->category;
            $need->delete();

            $this->auditLogger->log(
                'FACILITY_NEED_DELETED',
                $user->id,
                'facility_needs',
                $needId,
                ['facility_id' => $facility->id, 'category' => $category],
                $request
            );
        });

        return $this->successResponse(['message' => 'Facility need deleted successfully.']);
    }
}
