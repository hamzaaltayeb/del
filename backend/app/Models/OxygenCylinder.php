<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OxygenCylinder extends Model
{
    public const STATUS_FULL = 'FULL';

    public const STATUS_EMPTY = 'EMPTY';

    public const STATUS_IN_USE = 'IN_USE';

    public const STATUS_MAINTENANCE = 'MAINTENANCE';

    public const STATUS_DAMAGED = 'DAMAGED';

    public const STATUS_WITHDRAWN = 'WITHDRAWN';

    public const STATUSES = [
        self::STATUS_FULL,
        self::STATUS_EMPTY,
        self::STATUS_IN_USE,
        self::STATUS_MAINTENANCE,
        self::STATUS_DAMAGED,
        self::STATUS_WITHDRAWN,
    ];

    public const RETURN_ALLOWED_STATUSES = [
        self::STATUS_EMPTY,
        self::STATUS_FULL,
        self::STATUS_DAMAGED,
    ];

    protected $fillable = [
        'facility_id',
        'warehouse_id',
        'facility_department_id',
        'serial_number',
        'capacity_liters',
        'gas_type',
        'status',
        'current_location_note',
        'last_filled_at',
        'last_inspected_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity_liters' => 'decimal:2',
            'last_filled_at' => 'datetime',
            'last_inspected_at' => 'date:Y-m-d',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'facility_department_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(OxygenCylinderMovement::class, 'oxygen_cylinder_id');
    }
}
