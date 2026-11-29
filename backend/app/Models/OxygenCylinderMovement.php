<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class OxygenCylinderMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_RECEIVE = 'RECEIVE';

    public const TYPE_FILL = 'FILL';

    public const TYPE_DISPATCH = 'DISPATCH';

    public const TYPE_RETURN = 'RETURN';

    public const TYPE_TRANSFER = 'TRANSFER';

    public const TYPE_MAINTENANCE_START = 'MAINTENANCE_START';

    public const TYPE_MAINTENANCE_COMPLETE = 'MAINTENANCE_COMPLETE';

    public const TYPE_MARK_DAMAGED = 'MARK_DAMAGED';

    public const TYPE_WITHDRAW = 'WITHDRAW';

    public const TYPE_ADJUSTMENT = 'ADJUSTMENT';

    public const MOVEMENT_TYPES = [
        self::TYPE_RECEIVE,
        self::TYPE_FILL,
        self::TYPE_DISPATCH,
        self::TYPE_RETURN,
        self::TYPE_TRANSFER,
        self::TYPE_MAINTENANCE_START,
        self::TYPE_MAINTENANCE_COMPLETE,
        self::TYPE_MARK_DAMAGED,
        self::TYPE_WITHDRAW,
        self::TYPE_ADJUSTMENT,
    ];

    protected $fillable = [
        'oxygen_cylinder_id',
        'reference_code',
        'movement_type',
        'from_status',
        'to_status',
        'from_facility_id',
        'to_facility_id',
        'from_department_id',
        'to_department_id',
        'pressure_bar',
        'volume_liters',
        'reason',
        'performed_by_user_id',
        'performed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'pressure_bar' => 'decimal:2',
            'volume_liters' => 'decimal:2',
            'performed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Oxygen cylinder movements are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Oxygen cylinder movements are append-only and cannot be deleted.');
        });
    }

    public function cylinder(): BelongsTo
    {
        return $this->belongsTo(OxygenCylinder::class, 'oxygen_cylinder_id');
    }

    public function fromFacility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'from_facility_id');
    }

    public function toFacility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'to_facility_id');
    }

    public function fromDepartment(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'from_department_id');
    }

    public function toDepartment(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'to_department_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'performed_by_user_id');
    }
}
