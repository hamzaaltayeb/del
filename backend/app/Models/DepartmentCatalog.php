<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepartmentCatalog extends Model
{
    protected $table = 'department_catalog';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
