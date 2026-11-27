<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAssignment extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_TRANSFERRED = 'TRANSFERRED';

    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_COMPLETED,
        self::STATUS_TRANSFERRED,
        self::STATUS_CANCELLED,
    ];

    protected $table = 'staff_assignments';

    protected $fillable = [
        'staff_member_id',
        'facility_id',
        'facility_department_id',
        'assignment_role_ar',
        'assignment_role_en',
        'start_date',
        'end_date',
        'is_current',
        'status',
        'notes',
        'assigned_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'staff_member_id' => 'integer',
            'facility_id' => 'integer',
            'facility_department_id' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'is_current' => 'boolean',
        ];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    public function facilityDepartment(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'facility_department_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'assigned_by_user_id');
    }
}
