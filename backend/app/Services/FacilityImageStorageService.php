<?php

namespace App\Services;

use App\Models\FacilityImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FacilityImageStorageService
{
    public const DISK = 'facility_images';

    /**
     * Validate actual file magic bytes and dimensions, then store safely outside public root.
     *
     * @return array{
     *     storage_disk: string,
     *     storage_path: string,
     *     original_filename: string,
     *     mime_type: string,
     *     file_size_bytes: int,
     *     width_px: int,
     *     height_px: int,
     *     sha256_checksum: string
     * }
     */
    public function validateAndStore(UploadedFile $file, int $facilityId): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'image' => ['The uploaded file could not be processed.'],
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'image' => ['Temporary uploaded file is missing.'],
            ]);
        }

        $maxBytes = FacilityImage::MAX_FILE_SIZE_KB * 1024;
        $sizeBytes = filesize($realPath);
        if ($sizeBytes === false || $sizeBytes <= 0 || $sizeBytes > $maxBytes) {
            throw ValidationException::withMessages([
                'image' => ['Image file size must be between 1 byte and '.FacilityImage::MAX_FILE_SIZE_KB.' KB.'],
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);
        $allowedMap = FacilityImage::ALLOWED_MIME_EXTENSIONS;

        if (! array_key_exists($detectedMime, $allowedMap)) {
            throw ValidationException::withMessages([
                'image' => ['Unsupported or invalid image MIME type. Allowed formats: JPEG, PNG, WebP.'],
            ]);
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1]) || empty($imageInfo[2])) {
            throw ValidationException::withMessages([
                'image' => ['The uploaded file is not a valid readable image.'],
            ]);
        }

        $structuralMime = image_type_to_mime_type((int) $imageInfo[2]);
        if ($structuralMime !== $detectedMime) {
            throw ValidationException::withMessages([
                'image' => ['Image header mismatch detected.'],
            ]);
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        $this->assertValidDimensions($width, $height);

        $contents = file_get_contents($realPath);
        if ($contents === false) {
            throw ValidationException::withMessages([
                'image' => ['Unable to read uploaded image contents.'],
            ]);
        }

        $this->assertStructuralIntegrity($contents, $detectedMime);

        $extension = $allowedMap[$detectedMime];
        $storagePath = "{$facilityId}/".Str::uuid()->toString().".{$extension}";
        $checksum = hash('sha256', $contents);

        $sanitizedOriginal = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file->getClientOriginalName()));
        $sanitizedOriginal = Str::limit($sanitizedOriginal ?: "image.{$extension}", 200, '');

        Storage::disk(self::DISK)->put($storagePath, $contents);

        return [
            'storage_disk' => self::DISK,
            'storage_path' => $storagePath,
            'original_filename' => $sanitizedOriginal,
            'mime_type' => $detectedMime,
            'file_size_bytes' => $sizeBytes,
            'width_px' => $width,
            'height_px' => $height,
            'sha256_checksum' => $checksum,
        ];
    }

    private function assertValidDimensions(int $width, int $height): void
    {
        if ($width <= 0 || $height <= 0) {
            throw ValidationException::withMessages([
                'image' => ['Image dimensions must be positive non-zero values.'],
            ]);
        }

        if ($width > FacilityImage::MAX_WIDTH_PX) {
            throw ValidationException::withMessages([
                'image' => ['Image width exceeds maximum allowed '.FacilityImage::MAX_WIDTH_PX.' px.'],
            ]);
        }

        if ($height > FacilityImage::MAX_HEIGHT_PX) {
            throw ValidationException::withMessages([
                'image' => ['Image height exceeds maximum allowed '.FacilityImage::MAX_HEIGHT_PX.' px.'],
            ]);
        }

        // Division check prevents integer multiplication overflow even on 32-bit runtimes.
        if ($width > intdiv(FacilityImage::MAX_PIXELS, $height)) {
            throw ValidationException::withMessages([
                'image' => ['Image total pixel count exceeds maximum allowed '.FacilityImage::MAX_PIXELS.' pixels.'],
            ]);
        }
    }

    private function assertStructuralIntegrity(string $contents, string $mime): void
    {
        $length = strlen($contents);

        if ($mime === 'image/png') {
            $hasHeader = str_starts_with($contents, "\x89PNG\r\n\x1a\n");
            $hasIend = str_ends_with($contents, "IEND\xae\x42\x60\x82") || str_contains(substr($contents, -20), 'IEND');
            if (! $hasHeader || ! $hasIend || $length < 32) {
                throw ValidationException::withMessages([
                    'image' => ['The PNG image is corrupt or truncated.'],
                ]);
            }

            return;
        }

        if ($mime === 'image/jpeg') {
            $hasSoi = str_starts_with($contents, "\xff\xd8");
            $trimmed = rtrim($contents, "\0");
            $hasEoi = str_ends_with($trimmed, "\xff\xd9");
            if (! $hasSoi || ! $hasEoi || $length < 16) {
                throw ValidationException::withMessages([
                    'image' => ['The JPEG image is corrupt or truncated.'],
                ]);
            }

            return;
        }

        if ($mime === 'image/webp') {
            if ($length < 16 || substr($contents, 0, 4) !== 'RIFF' || substr($contents, 8, 4) !== 'WEBP') {
                throw ValidationException::withMessages([
                    'image' => ['The WebP image is corrupt or truncated.'],
                ]);
            }

            $unpacked = unpack('Vsize', substr($contents, 4, 4));
            $declaredTotal = is_array($unpacked) ? ((int) $unpacked['size']) + 8 : 0;
            if ($declaredTotal < 16 || $length < $declaredTotal) {
                throw ValidationException::withMessages([
                    'image' => ['The WebP image is truncated.'],
                ]);
            }
        }
    }

    public function deleteIfExists(string $disk, string $path): void
    {
        if ($path !== '' && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    public function streamResponse(FacilityImage $image, bool $isPublic): StreamedResponse
    {
        $disk = Storage::disk($image->storage_disk);
        if (! $disk->exists($image->storage_path)) {
            throw new NotFoundHttpException('Stored image file is missing.');
        }

        $extension = FacilityImage::ALLOWED_MIME_EXTENSIONS[$image->mime_type] ?? 'bin';
        $safeFilename = "facility-{$image->facility_id}-image-{$image->id}.{$extension}";
        $cacheHeader = $isPublic
            ? 'public, max-age=3600'
            : 'private, no-store, no-cache, must-revalidate';

        return $disk->response($image->storage_path, $safeFilename, [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cacheHeader,
        ]);
    }
}
