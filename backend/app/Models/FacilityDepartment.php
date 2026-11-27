<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityDepartment extends Model
{
    use HasFactory;

    public const OPERATIONAL_STATUSES = [
        'OPERATIONAL',
        'LIMITED',
        'SUSPENDED',
    ];

    protected $table = 'facility_departments';

    protected $fillable = [
        'facility_id',
        'department_catalog_id',
        'is_active',
        'operational_status',
        'bed_capacity',
        'service_hours',
        'is_public_visible',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'facility_id' => 'integer',
            'department_catalog_id' => 'integer',
            'is_active' => 'boolean',
            'bed_capacity' => 'integer',
            'is_public_visible' => 'boolean',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    public function departmentCatalog(): BelongsTo
    {
        return $this->belongsTo(DepartmentCatalog::class, 'department_catalog_id');
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class, 'facility_department_id');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(FacilityEquipment::class, 'facility_department_id');
    }

    public function needs(): HasMany
    {
        return $this->hasMany(FacilityNeed::class, 'facility_department_id');
    }
}
