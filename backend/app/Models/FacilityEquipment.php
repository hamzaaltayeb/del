<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityEquipment extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'DIAGNOSTIC',
        'SURGICAL',
        'LIFE_SUPPORT',
        'LABORATORY',
        'RADIOLOGY',
        'COLD_CHAIN',
        'POWER_WATER',
        'IT_COMMUNICATION',
        'OTHER',
    ];

    public const CONDITION_STATUSES = [
        'NEW',
        'GOOD',
        'FAIR',
        'NEEDS_REPAIR',
        'OUT_OF_SERVICE',
    ];

    protected $table = 'facility_equipment';

    protected $fillable = [
        'facility_id',
        'facility_department_id',
        'asset_code',
        'name_ar',
        'name_en',
        'category',
        'quantity_total',
        'quantity_functional',
        'condition_status',
        'manufacturer',
        'model_number',
        'serial_number',
        'last_inspected_at',
        'notes',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'facility_id' => 'integer',
            'facility_department_id' => 'integer',
            'quantity_total' => 'integer',
            'quantity_functional' => 'integer',
            'last_inspected_at' => 'date:Y-m-d',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    public function facilityDepartment(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'facility_department_id');
    }
}
