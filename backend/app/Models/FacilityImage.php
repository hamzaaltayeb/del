<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityImage extends Model
{
    use HasFactory;

    public const VISIBILITY_PUBLIC = 'PUBLIC';

    public const VISIBILITY_PRIVATE = 'PRIVATE';

    public const VISIBILITIES = [
        self::VISIBILITY_PUBLIC,
        self::VISIBILITY_PRIVATE,
    ];

    public const IMAGE_TYPES = [
        'EXTERIOR',
        'DEPARTMENT',
        'EQUIPMENT',
        'DAMAGE_ASSESSMENT',
        'DOCUMENTATION',
        'OTHER',
    ];

    public const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public const MAX_FILE_SIZE_KB = 2048;

    public const MAX_WIDTH_PX = 4096;

    public const MAX_HEIGHT_PX = 4096;

    /**
     * 12 megapixels (~48 MB decoded RGBA bitmap), safely within PHP 128M memory_limit.
     */
    public const MAX_PIXELS = 12_000_000;

    protected $table = 'facility_images';

    protected $fillable = [
        'facility_id',
        'visibility',
        'image_type',
        'caption_ar',
        'caption_en',
        'is_primary',
        'storage_disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'width_px',
        'height_px',
        'sha256_checksum',
        'uploaded_by_user_id',
    ];

    protected $hidden = [
        'storage_disk',
        'storage_path',
    ];

    protected function casts(): array
    {
        return [
            'facility_id' => 'integer',
            'is_primary' => 'boolean',
            'file_size_bytes' => 'integer',
            'width_px' => 'integer',
            'height_px' => 'integer',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'uploaded_by_user_id');
    }

    /**
     * Public-safe metadata for published facility images.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'facility_id' => $this->facility_id,
            'image_type' => $this->image_type,
            'caption_ar' => $this->caption_ar,
            'caption_en' => $this->caption_en,
            'is_primary' => $this->is_primary,
            'mime_type' => $this->mime_type,
            'width_px' => $this->width_px,
            'height_px' => $this->height_px,
            'file_url' => "/api/v1/public/facilities/{$this->facility_id}/images/{$this->id}",
        ];
    }
}
