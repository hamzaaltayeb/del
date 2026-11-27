<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiagnosticTestCatalog extends Model
{
    protected $table = 'diagnostic_test_catalog';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'category',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
