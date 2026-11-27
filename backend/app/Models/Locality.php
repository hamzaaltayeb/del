<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
