<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReplaceFacilityImageRequest;
use App\Http\Requests\Api\V1\UpdateFacilityImageRequest;
use App\Http\Requests\Api\V1\UploadFacilityImageRequest;
use App\Models\FacilityImage;
use App\Models\HealthFacility;
use App\Services\AuditLogger;
use App\Services\FacilityImageStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FacilityImageController extends Controller
{
    public function __construct(
        private readonly FacilityImageStorageService $imageStorage,
        private readonly AuditLogger $auditLogger
    ) {}

    public function index(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', FacilityImage::class);

        $images = $facility->images()
            ->orderByDesc('is_primary')
            ->orderByDesc('id')
            ->get()
            ->map(fn (FacilityImage $img) => $this->serializeInternal($img))
            ->values();

        return $this->successResponse($images);
    }

    public function store(UploadFacilityImageRequest $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'upload', [FacilityImage::class, $facility]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $stored = $this->imageStorage->validateAndStore($request->file('image'), $facility->id);

        try {
            $image = DB::transaction(function () use ($facility, $validated, $stored, $user, $request): FacilityImage {
                $isPrimary = (bool) ($validated['is_primary'] ?? false);
                if ($isPrimary) {
                    FacilityImage::where('facility_id', $facility->id)
                        ->where('is_primary', true)
                        ->update(['is_primary' => false]);
                }

                $image = FacilityImage::create([
                    'facility_id' => $facility->id,
                    'visibility' => $validated['visibility'],
                    'image_type' => $validated['image_type'],
                    'caption_ar' => $validated['caption_ar'] ?? null,
                    'caption_en' => $validated['caption_en'] ?? null,
                    'is_primary' => $isPrimary,
                    'storage_disk' => $stored['storage_disk'],
                    'storage_path' => $stored['storage_path'],
                    'original_filename' => $stored['original_filename'],
                    'mime_type' => $stored['mime_type'],
                    'file_size_bytes' => $stored['file_size_bytes'],
                    'width_px' => $stored['width_px'],
                    'height_px' => $stored['height_px'],
                    'sha256_checksum' => $stored['sha256_checksum'],
                    'uploaded_by_user_id' => $user->id,
                ]);

                $this->auditLogger->log(
                    'FACILITY_IMAGE_UPLOADED',
                    $user->id,
                    'facility_images',
                    (string) $image->id,
                    [
                        'facility_id' => $facility->id,
                        'visibility' => $image->visibility,
                        'mime_type' => $image->mime_type,
                        'file_size_bytes' => $image->file_size_bytes,
                    ],
                    $request
                );

                return $image;
            });
        } catch (Throwable $e) {
            $this->imageStorage->deleteIfExists($stored['storage_disk'], $stored['storage_path']);
            throw $e;
        }

        return $this->successResponse($this->serializeInternal($image), 201);
    }

    public function showFile(Request $request, HealthFacility $facility, FacilityImage $image): StreamedResponse
    {
        $this->assertBelongsToFacility($image->facility_id, $facility->id);
        $this->authorizeUser($request, 'viewFile', [$image, $facility]);

        return $this->imageStorage->streamResponse($image, false);
    }

    public function update(
        UpdateFacilityImageRequest $request,
        HealthFacility $facility,
        FacilityImage $image
    ): JsonResponse {
        $this->assertBelongsToFacility($image->facility_id, $facility->id);
        $this->authorizeUser($request, 'update', [$image, $facility]);
        $user = $this->authUser($request);
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($facility, $image, $validated, $user, $request): FacilityImage {
            if (! empty($validated['is_primary'])) {
                FacilityImage::where('facility_id', $facility->id)
                    ->where('id', '!=', $image->id)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }

            $image->update($validated);

            $this->auditLogger->log(
                'FACILITY_IMAGE_UPDATED',
                $user->id,
                'facility_images',
                (string) $image->id,
                ['facility_id' => $facility->id, 'changed_fields' => array_keys($validated)],
                $request
            );

            return $image->fresh();
        });

        return $this->successResponse($this->serializeInternal($updated));
    }

    public function replace(
        ReplaceFacilityImageRequest $request,
        HealthFacility $facility,
        FacilityImage $image
    ): JsonResponse {
        $this->assertBelongsToFacility($image->facility_id, $facility->id);
        $this->authorizeUser($request, 'update', [$image, $facility]);
        $user = $this->authUser($request);

        $oldDisk = $image->storage_disk;
        $oldPath = $image->storage_path;
        $stored = $this->imageStorage->validateAndStore($request->file('image'), $facility->id);

        try {
            $updated = DB::transaction(function () use ($facility, $image, $stored, $user, $request): FacilityImage {
                $image->update([
                    'storage_disk' => $stored['storage_disk'],
                    'storage_path' => $stored['storage_path'],
                    'original_filename' => $stored['original_filename'],
                    'mime_type' => $stored['mime_type'],
                    'file_size_bytes' => $stored['file_size_bytes'],
                    'width_px' => $stored['width_px'],
                    'height_px' => $stored['height_px'],
                    'sha256_checksum' => $stored['sha256_checksum'],
                    'uploaded_by_user_id' => $user->id,
                ]);

                $this->auditLogger->log(
                    'FACILITY_IMAGE_REPLACED',
                    $user->id,
                    'facility_images',
                    (string) $image->id,
                    [
                        'facility_id' => $facility->id,
                        'mime_type' => $image->mime_type,
                        'file_size_bytes' => $image->file_size_bytes,
                    ],
                    $request
                );

                return $image->fresh();
            });
        } catch (Throwable $e) {
            $this->imageStorage->deleteIfExists($stored['storage_disk'], $stored['storage_path']);
            throw $e;
        }

        $this->imageStorage->deleteIfExists($oldDisk, $oldPath);

        return $this->successResponse($this->serializeInternal($updated));
    }

    public function destroy(Request $request, HealthFacility $facility, FacilityImage $image): JsonResponse
    {
        $this->assertBelongsToFacility($image->facility_id, $facility->id);
        $this->authorizeUser($request, 'delete', [$image, $facility]);
        $user = $this->authUser($request);

        $disk = $image->storage_disk;
        $path = $image->storage_path;

        DB::transaction(function () use ($facility, $image, $user, $request): void {
            $imageId = (string) $image->id;
            $visibility = $image->visibility;
            $image->delete();

            $this->auditLogger->log(
                'FACILITY_IMAGE_DELETED',
                $user->id,
                'facility_images',
                $imageId,
                ['facility_id' => $facility->id, 'visibility' => $visibility],
                $request
            );
        });

        $this->imageStorage->deleteIfExists($disk, $path);

        return $this->successResponse(['message' => 'Facility image deleted successfully.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeInternal(FacilityImage $image): array
    {
        return [
            'id' => $image->id,
            'facility_id' => $image->facility_id,
            'visibility' => $image->visibility,
            'image_type' => $image->image_type,
            'caption_ar' => $image->caption_ar,
            'caption_en' => $image->caption_en,
            'is_primary' => $image->is_primary,
            'original_filename' => $image->original_filename,
            'mime_type' => $image->mime_type,
            'file_size_bytes' => $image->file_size_bytes,
            'width_px' => $image->width_px,
            'height_px' => $image->height_px,
            'sha256_checksum' => $image->sha256_checksum,
            'file_endpoint' => "/facilities/{$image->facility_id}/images/{$image->id}/file",
            'created_at' => $image->created_at?->toIso8601String(),
        ];
    }
}
