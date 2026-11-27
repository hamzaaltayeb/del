<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffMember extends Model
{
    use HasFactory;

    public const CADRE_CATEGORIES = [
        'PHYSICIAN',
        'SPECIALIST',
        'PHARMACIST',
        'NURSE',
        'MIDWIFE',
        'LAB_TECHNICIAN',
        'RADIOLOGY_TECHNICIAN',
        'ANESTHESIA_TECHNICIAN',
        'ADMIN_SUPPORT',
        'OTHER',
    ];

    public const EMPLOYMENT_TYPES = [
        'PERMANENT',
        'CONTRACT',
        'SECONDED',
        'VOLUNTEER',
    ];

    public const EMPLOYMENT_STATUSES = [
        'ACTIVE',
        'ON_LEAVE',
        'SUSPENDED',
        'ARCHIVED',
    ];

    protected $table = 'staff_members';

    protected $fillable = [
        'employee_code',
        'full_name_ar',
        'full_name_en',
        'cadre_category',
        'specialization_ar',
        'specialization_en',
        'license_number',
        'employment_type',
        'employment_status',
        'primary_facility_id',
        'private_phone',
        'private_email',
        'national_id_masked',
        'notes',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'primary_facility_id' => 'integer',
        ];
    }

    public function primaryFacility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'primary_facility_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class, 'staff_member_id');
    }

    public function currentAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class, 'staff_member_id')->where('is_current', true);
    }
}
