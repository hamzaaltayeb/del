<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityNeed extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'EQUIPMENT',
        'STAFFING',
        'INFRASTRUCTURE',
        'POWER_WATER',
        'MEDICAL_SUPPLIES',
        'TRANSPORT',
        'OTHER',
    ];

    public const PRIORITIES = [
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL',
    ];

    public const STATUSES = [
        'OPEN',
        'UNDER_REVIEW',
        'APPROVED',
        'FULFILLED',
        'DEFERRED',
        'CANCELLED',
    ];

    protected $table = 'facility_needs';

    protected $fillable = [
        'facility_id',
        'facility_department_id',
        'category',
        'title_ar',
        'title_en',
        'description',
        'priority',
        'requested_quantity',
        'unit_label',
        'status',
        'reported_date',
        'target_date',
        'resolved_at',
        'internal_notes',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'facility_id' => 'integer',
            'facility_department_id' => 'integer',
            'requested_quantity' => 'integer',
            'reported_date' => 'date:Y-m-d',
            'target_date' => 'date:Y-m-d',
            'resolved_at' => 'datetime',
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
