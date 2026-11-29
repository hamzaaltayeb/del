<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryBatch extends Model
{
    public const ITEM_TYPE_MEDICINE = 'MEDICINE';

    public const ITEM_TYPE_LAB_SUPPLY = 'LAB_SUPPLY';

    public const ITEM_TYPES = [
        self::ITEM_TYPE_MEDICINE,
        self::ITEM_TYPE_LAB_SUPPLY,
    ];

    protected $fillable = [
        'warehouse_id',
        'item_type',
        'medicine_catalog_id',
        'lab_supply_catalog_id',
        'batch_number',
        'unit_of_measure',
        'quantity_received',
        'quantity_remaining',
        'low_stock_threshold',
        'manufacturing_date',
        'expiry_date',
        'receiving_reference',
        'supplier_name',
        'storage_location',
        'received_at',
        'received_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity_received' => 'decimal:3',
            'quantity_remaining' => 'decimal:3',
            'low_stock_threshold' => 'decimal:3',
            'manufacturing_date' => 'date:Y-m-d',
            'expiry_date' => 'date:Y-m-d',
            'received_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(MedicineCatalog::class, 'medicine_catalog_id');
    }

    public function labSupply(): BelongsTo
    {
        return $this->belongsTo(LabSupplyCatalog::class, 'lab_supply_catalog_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'received_by_user_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(StockLedgerEntry::class, 'batch_id');
    }
}
