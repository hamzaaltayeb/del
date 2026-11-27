<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Locality extends Model
{
    protected $table = 'localities';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'is_provisional',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_provisional' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(HealthFacility::class, 'locality_id');
    }
}
