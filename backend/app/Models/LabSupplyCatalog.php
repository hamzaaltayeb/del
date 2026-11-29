<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabSupplyCatalog extends Model
{
    public const CATEGORY_REAGENT = 'REAGENT';

    public const CATEGORY_CONSUMABLE = 'CONSUMABLE';

    public const CATEGORY_KIT = 'KIT';

    public const CATEGORY_CONTROL = 'CONTROL';

    public const CATEGORIES = [
        self::CATEGORY_REAGENT,
        self::CATEGORY_CONSUMABLE,
        self::CATEGORY_KIT,
        self::CATEGORY_CONTROL,
    ];

    protected $table = 'lab_supply_catalog';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'category',
        'unit_of_measure',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'lab_supply_catalog_id');
    }
}
