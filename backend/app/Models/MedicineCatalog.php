<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicineCatalog extends Model
{
    protected $table = 'medicine_catalog';

    protected $fillable = [
        'code',
        'generic_name_ar',
        'generic_name_en',
        'dosage_form',
        'strength',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
