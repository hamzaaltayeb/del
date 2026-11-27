<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatisticalIndicator extends Model
{
    public const ROLE_PRIMARY_TOTAL = 'PRIMARY_TOTAL';

    public const ROLE_SUBSET_BREAKDOWN = 'SUBSET_BREAKDOWN';

    public const LEVEL_FACILITY_ONLY = 'FACILITY_ONLY';

    public const LEVEL_DEPARTMENT_ONLY = 'DEPARTMENT_ONLY';

    public const LEVEL_BOTH_PERMITTED = 'BOTH_PERMITTED';

    protected $table = 'statistical_indicators';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'aggregation_role',
        'reporting_level',
        'parent_indicator_id',
        'unit',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function parentIndicator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_indicator_id');
    }
}
