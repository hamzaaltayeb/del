<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HealthFacility extends Model
{
    use HasFactory;

    public const FACILITY_TYPES = [
        'TEACHING_HOSPITAL',
        'GENERAL_HOSPITAL',
        'SPECIALTY_HOSPITAL',
        'RURAL_HOSPITAL',
        'HEALTH_CENTER',
        'PRIMARY_CARE_UNIT',
    ];

    public const OWNERSHIP_TYPES = [
        'GOVERNMENT',
        'MILITARY_POLICE',
        'NGO',
        'PRIVATE',
    ];

    public const OPERATIONAL_STATUSES = [
        'ACTIVE',
        'PARTIAL',
        'SUSPENDED',
        'CLOSED',
    ];

    public const PUBLICATION_DRAFT = 'DRAFT';

    public const PUBLICATION_PUBLISHED = 'PUBLISHED';

    public const PUBLICATION_ARCHIVED = 'ARCHIVED';

    public const PUBLICATION_STATUSES = [
        self::PUBLICATION_DRAFT,
        self::PUBLICATION_PUBLISHED,
        self::PUBLICATION_ARCHIVED,
    ];

    protected $table = 'health_facilities';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'facility_type',
        'ownership_type',
        'locality_id',
        'address_ar',
        'address_en',
        'public_phone',
        'internal_phone',
        'internal_email',
        'operational_status',
        'is_emergency_24_7',
        'total_beds',
        'icu_beds',
        'publication_status',
        'published_at',
        'archived_at',
        'archive_reason',
        'notes',
        'created_by_user_id',
        'updated_by_user_id',
        'archived_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_emergency_24_7' => 'boolean',
            'total_beds' => 'integer',
            'icu_beds' => 'integer',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class, 'locality_id');
    }

    public function facilityDepartments(): HasMany
    {
        return $this->hasMany(FacilityDepartment::class, 'facility_id');
    }

    public function primaryStaff(): HasMany
    {
        return $this->hasMany(StaffMember::class, 'primary_facility_id');
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class, 'facility_id');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(FacilityEquipment::class, 'facility_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(FacilityImage::class, 'facility_id');
    }

    public function needs(): HasMany
    {
        return $this->hasMany(FacilityNeed::class, 'facility_id');
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class, 'facility_id');
    }

    public function diagnosticTests(): HasMany
    {
        return $this->hasMany(FacilityDiagnosticTest::class, 'facility_id');
    }

    public function labTests(): HasMany
    {
        return $this->hasMany(FacilityDiagnosticTest::class, 'facility_id');
    }

    public function oxygenCylinders(): HasMany
    {
        return $this->hasMany(OxygenCylinder::class, 'facility_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'created_by_user_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'updated_by_user_id');
    }

    /**
     * Strict public representation stripping internal contacts, notes, and user tracking.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'facility_type' => $this->facility_type,
            'ownership_type' => $this->ownership_type,
            'locality' => $this->relationLoaded('locality') && $this->locality ? [
                'id' => $this->locality->id,
                'code' => $this->locality->code,
                'name_ar' => $this->locality->name_ar,
                'name_en' => $this->locality->name_en,
                'is_provisional' => $this->locality->is_provisional,
            ] : null,
            'address_ar' => $this->address_ar,
            'address_en' => $this->address_en,
            'public_phone' => $this->public_phone,
            'operational_status' => $this->operational_status,
            'is_emergency_24_7' => $this->is_emergency_24_7,
            'total_beds' => $this->total_beds,
            'icu_beds' => $this->icu_beds,
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
