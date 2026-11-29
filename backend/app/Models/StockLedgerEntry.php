<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class StockLedgerEntry extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_OPENING_BALANCE = 'OPENING_BALANCE';

    public const TYPE_RECEIPT = 'RECEIPT';

    public const TYPE_ISSUE = 'ISSUE';

    public const TYPE_TRANSFER_OUT = 'TRANSFER_OUT';

    public const TYPE_TRANSFER_IN = 'TRANSFER_IN';

    public const TYPE_RETURN = 'RETURN';

    public const TYPE_ADJUSTMENT = 'ADJUSTMENT';

    public const TYPE_LOSS_DAMAGE = 'LOSS_DAMAGE';

    public const TYPE_EXPIRY_DISPOSAL = 'EXPIRY_DISPOSAL';

    public const MOVEMENT_TYPES = [
        self::TYPE_OPENING_BALANCE,
        self::TYPE_RECEIPT,
        self::TYPE_ISSUE,
        self::TYPE_TRANSFER_OUT,
        self::TYPE_TRANSFER_IN,
        self::TYPE_RETURN,
        self::TYPE_ADJUSTMENT,
        self::TYPE_LOSS_DAMAGE,
        self::TYPE_EXPIRY_DISPOSAL,
    ];

    protected $fillable = [
        'reference_code',
        'warehouse_id',
        'batch_id',
        'item_type',
        'medicine_catalog_id',
        'lab_supply_catalog_id',
        'movement_type',
        'quantity_delta',
        'balance_after',
        'destination_facility_id',
        'destination_department_id',
        'destination_warehouse_id',
        'transfer_id',
        'reason',
        'is_exceptional_expired_issue',
        'performed_by_user_id',
        'performed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_delta' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'is_exceptional_expired_issue' => 'boolean',
            'performed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Stock ledger entries are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Stock ledger entries are append-only and cannot be deleted.');
        });
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(MedicineCatalog::class, 'medicine_catalog_id');
    }

    public function labSupply(): BelongsTo
    {
        return $this->belongsTo(LabSupplyCatalog::class, 'lab_supply_catalog_id');
    }

    public function destinationFacility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'destination_facility_id');
    }

    public function destinationDepartment(): BelongsTo
    {
        return $this->belongsTo(FacilityDepartment::class, 'destination_department_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'performed_by_user_id');
    }
}
