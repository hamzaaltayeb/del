<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreFacilityRequest;
use App\Http\Requests\Api\V1\UpdateFacilityRequest;
use App\Models\HealthFacility;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacilityController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', HealthFacility::class);

        $query = HealthFacility::query()
            ->with('locality')
            ->withCount([
                'facilityDepartments',
                'staffAssignments as active_assignments_count' => fn ($q) => $q->where('is_current', true),
                'equipment',
                'images',
                'needs as open_needs_count' => fn ($q) => $q->whereIn('status', ['OPEN', 'UNDER_REVIEW', 'APPROVED']),
            ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like): void {
                $q->where('name_ar', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('code', 'like', $like);
            });
        }

        if ($localityId = $request->query('locality_id')) {
            $query->where('locality_id', (int) $localityId);
        }

        if ($facilityType = $request->query('facility_type')) {
            $query->where('facility_type', (string) $facilityType);
        }

        if ($pubStatus = $request->query('publication_status')) {
            $query->where('publication_status', (string) $pubStatus);
        }

        if ($opStatus = $request->query('operational_status')) {
            $query->where('operational_status', (string) $opStatus);
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return $this->paginatedResponse($paginator);
    }

    public function store(StoreFacilityRequest $request): JsonResponse
    {
        $this->authorizeUser($request, 'create', HealthFacility::class);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $facility = DB::transaction(function () use ($validated, $user, $request): HealthFacility {
            $facility = HealthFacility::create([
                ...$validated,
                'publication_status' => HealthFacility::PUBLICATION_DRAFT,
                'created_by_user_id' => $user->id,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'FACILITY_CREATED',
                $user->id,
                'health_facilities',
                (string) $facility->id,
                ['code' => $facility->code, 'locality_id' => $facility->locality_id],
                $request
            );

            return $facility->load('locality');
        });

        return $this->successResponse($facility, 201);
    }

    public function show(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'view', $facility);

        $facility->load('locality')->loadCount([
            'facilityDepartments',
            'staffAssignments as active_assignments_count' => fn ($q) => $q->where('is_current', true),
            'equipment',
            'images',
            'needs as open_needs_count' => fn ($q) => $q->whereIn('status', ['OPEN', 'UNDER_REVIEW', 'APPROVED']),
        ]);

        return $this->successResponse($facility);
    }

    public function update(UpdateFacilityRequest $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'update', $facility);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($facility, $validated, $user, $request): HealthFacility {
            $facility->update([
                ...$validated,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'FACILITY_UPDATED',
                $user->id,
                'health_facilities',
                (string) $facility->id,
                ['code' => $facility->code, 'changed_fields' => array_keys($validated)],
                $request
            );

            return $facility->fresh('locality');
        });

        return $this->successResponse($updated);
    }

    public function publish(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'publish', $facility);
        $user = $this->authUser($request);

        $updated = DB::transaction(function () use ($facility, $user, $request): HealthFacility {
            $facility->update([
                'publication_status' => HealthFacility::PUBLICATION_PUBLISHED,
                'published_at' => $facility->published_at ?? now(),
                'archived_at' => null,
                'archive_reason' => null,
                'archived_by_user_id' => null,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'FACILITY_PUBLISHED',
                $user->id,
                'health_facilities',
                (string) $facility->id,
                ['code' => $facility->code],
                $request
            );

            return $facility->fresh('locality');
        });

        return $this->successResponse($updated);
    }

    public function archive(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'archive', $facility);
        $user = $this->authUser($request);
        $validated = $request->validate([
            'archive_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = DB::transaction(function () use ($facility, $user, $validated, $request): HealthFacility {
            $facility->update([
                'publication_status' => HealthFacility::PUBLICATION_ARCHIVED,
                'archived_at' => now(),
                'archive_reason' => $validated['archive_reason'] ?? null,
                'archived_by_user_id' => $user->id,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditLogger->log(
                'FACILITY_ARCHIVED',
                $user->id,
                'health_facilities',
                (string) $facility->id,
                ['code' => $facility->code, 'reason' => $validated['archive_reason'] ?? null],
                $request
            );

            return $facility->fresh('locality');
        });

        return $this->successResponse($updated);
    }

    public function destroy(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'delete', $facility);
        $user = $this->authUser($request);

        $hasDependencies = $facility->staffAssignments()->exists()
            || $facility->facilityDepartments()->exists()
            || $facility->equipment()->exists()
            || $facility->images()->exists()
            || $facility->needs()->exists()
            || $facility->primaryStaff()->exists()
            || $facility->warehouses()->exists()
            || $facility->diagnosticTests()->exists()
            || $facility->oxygenCylinders()->exists();

        if ($hasDependencies) {
            return $this->errorResponse(
                'FACILITY_HAS_DEPENDENCIES',
                'Facilities with linked departments, staff, equipment, images, or needs must be archived rather than permanently deleted.',
                409
            );
        }

        DB::transaction(function () use ($facility, $user, $request): void {
            $facilityId = (string) $facility->id;
            $code = $facility->code;
            $facility->delete();

            $this->auditLogger->log(
                'FACILITY_DELETED',
                $user->id,
                'health_facilities',
                $facilityId,
                ['code' => $code],
                $request
            );
        });

        return $this->successResponse(['message' => 'Facility deleted successfully.']);
    }
}
