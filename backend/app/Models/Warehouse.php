<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    public const TYPE_CENTRAL = 'CENTRAL_WAREHOUSE';

    public const TYPE_REGIONAL = 'REGIONAL_WAREHOUSE';

    public const TYPE_FACILITY = 'FACILITY_STORE';

    public const TYPE_PHARMACY = 'PHARMACY_STORE';

    public const TYPE_LABORATORY = 'LABORATORY_STORE';

    public const TYPE_OXYGEN = 'OXYGEN_STORE';

    public const TYPES = [
        self::TYPE_CENTRAL,
        self::TYPE_REGIONAL,
        self::TYPE_FACILITY,
        self::TYPE_PHARMACY,
        self::TYPE_LABORATORY,
        self::TYPE_OXYGEN,
    ];

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'warehouse_type',
        'facility_id',
        'locality_id',
        'facility_department_id',
        'is_active',
        'notes',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class, 'locality_id');
    }

    public function facilityDepartment(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'facility_department_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'warehouse_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(StockLedgerEntry::class, 'warehouse_id');
    }
}
