<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseTransferItem extends Model
{
    protected $fillable = [
        'transfer_id',
        'source_batch_id',
        'destination_batch_id',
        'quantity_dispatched',
        'quantity_received',
        'discrepancy_quantity',
        'discrepancy_reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity_dispatched' => 'decimal:3',
            'quantity_received' => 'decimal:3',
            'discrepancy_quantity' => 'decimal:3',
        ];
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(WarehouseTransfer::class, 'transfer_id');
    }

    public function sourceBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'source_batch_id');
    }

    public function destinationBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'destination_batch_id');
    }
}
