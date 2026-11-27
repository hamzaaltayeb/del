<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FacilityImage;
use App\Models\HealthFacility;
use App\Services\FacilityImageStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicFacilityController extends Controller
{
    public function __construct(private readonly FacilityImageStorageService $imageStorage) {}

    public function index(Request $request): JsonResponse
    {
        $query = HealthFacility::query()
            ->with('locality')
            ->withCount([
                'facilityDepartments as active_departments_count' => fn ($q) => $q
                    ->where('is_active', true)
                    ->where('is_public_visible', true),
            ])
            ->where('publication_status', HealthFacility::PUBLICATION_PUBLISHED);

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

        if ($operationalStatus = $request->query('operational_status')) {
            $query->where('operational_status', (string) $operationalStatus);
        }

        if ($request->query('is_emergency_24_7') !== null && $request->query('is_emergency_24_7') !== '') {
            $query->where('is_emergency_24_7', filter_var($request->query('is_emergency_24_7'), FILTER_VALIDATE_BOOLEAN));
        }

        $paginator = $query
            ->orderBy('name_ar')
            ->paginate($this->perPage($request, 12, 50));

        return $this->paginatedResponse($paginator, function (HealthFacility $facility): array {
            $payload = $facility->toPublicArray();
            $payload['active_departments_count'] = (int) ($facility->active_departments_count ?? 0);

            return $payload;
        });
    }

    public function show(HealthFacility $facility): JsonResponse
    {
        if ($facility->publication_status !== HealthFacility::PUBLICATION_PUBLISHED) {
            throw new NotFoundHttpException('Facility not found.');
        }

        $facility->load([
            'locality',
            'facilityDepartments' => fn ($q) => $q
                ->where('is_active', true)
                ->where('is_public_visible', true)
                ->with('departmentCatalog'),
            'images' => fn ($q) => $q
                ->where('visibility', FacilityImage::VISIBILITY_PUBLIC)
                ->orderByDesc('is_primary')
                ->orderBy('id'),
        ]);

        $data = $facility->toPublicArray();
        $data['departments'] = $facility->facilityDepartments
            ->sortBy(fn ($fd) => $fd->departmentCatalog?->sort_order ?? 999)
            ->values()
            ->map(fn ($fd) => [
                'id' => $fd->id,
                'department_catalog_id' => $fd->department_catalog_id,
                'code' => $fd->departmentCatalog?->code,
                'name_ar' => $fd->departmentCatalog?->name_ar,
                'name_en' => $fd->departmentCatalog?->name_en,
                'operational_status' => $fd->operational_status,
                'service_hours' => $fd->service_hours,
            ])
            ->all();

        $data['images'] = $facility->images
            ->map(fn (FacilityImage $img) => $img->toPublicArray())
            ->values()
            ->all();

        return $this->successResponse($data);
    }

    public function showImage(HealthFacility $facility, FacilityImage $image): StreamedResponse
    {
        $this->assertBelongsToFacility($image->facility_id, $facility->id);

        if (
            $facility->publication_status !== HealthFacility::PUBLICATION_PUBLISHED
            || $image->visibility !== FacilityImage::VISIBILITY_PUBLIC
        ) {
            throw new NotFoundHttpException('Image not found.');
        }

        return $this->imageStorage->streamResponse($image, true);
    }
}
