<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityDiagnosticTest extends Model
{
    public const STATUS_AVAILABLE = 'AVAILABLE';

    public const STATUS_LIMITED = 'LIMITED';

    public const STATUS_UNAVAILABLE = 'UNAVAILABLE';

    public const STATUS_MAINTENANCE = 'MAINTENANCE';

    public const STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_LIMITED,
        self::STATUS_UNAVAILABLE,
        self::STATUS_MAINTENANCE,
    ];

    protected $fillable = [
        'facility_id',
        'diagnostic_test_catalog_id',
        'facility_department_id',
        'facility_equipment_id',
        'required_lab_supply_id',
        'is_available',
        'availability_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    public function diagnosticTest(): BelongsTo
    {
        return $this->belongsTo(DiagnosticTestCatalog::class, 'diagnostic_test_catalog_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'facility_department_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(FacilityEquipment::class, 'facility_equipment_id');
    }

    public function requiredLabSupply(): BelongsTo
    {
        return $this->belongsTo(LabSupplyCatalog::class, 'required_lab_supply_id');
    }
}
