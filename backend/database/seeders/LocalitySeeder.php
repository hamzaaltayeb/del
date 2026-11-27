<?php

namespace Database\Seeders;

use App\Models\Locality;
use Illuminate\Database\Seeder;

class LocalitySeeder extends Seeder
{
    public function run(): void
    {
        $localities = [
            ['code' => 'KOSTI', 'name_ar' => 'كوستي', 'name_en' => 'Kosti', 'sort_order' => 1],
            ['code' => 'RABAK', 'name_ar' => 'ربك', 'name_en' => 'Rabak', 'sort_order' => 2],
            ['code' => 'AD_DUEIM', 'name_ar' => 'الدويم', 'name_en' => 'Ad Dueim', 'sort_order' => 3],
            ['code' => 'AL_QUTAYNAH', 'name_ar' => 'القطينة', 'name_en' => 'Al Qutaynah', 'sort_order' => 4],
            ['code' => 'AL_JABALAYN', 'name_ar' => 'الجبلين', 'name_en' => 'Al Jabalayn', 'sort_order' => 5],
            ['code' => 'UM_RIMTA', 'name_ar' => 'أم رمتة', 'name_en' => 'Um Rimta', 'sort_order' => 6],
            ['code' => 'TENDELTI', 'name_ar' => 'تندلتي', 'name_en' => 'Tendelti', 'sort_order' => 7],
            ['code' => 'GULI', 'name_ar' => 'قلي', 'name_en' => 'Guli', 'sort_order' => 8],
            ['code' => 'AS_SALAM', 'name_ar' => 'السلام', 'name_en' => 'As Salam', 'sort_order' => 9],
        ];

        foreach ($localities as $locality) {
            Locality::updateOrCreate(
                ['code' => $locality['code']],
                [
                    'name_ar' => $locality['name_ar'],
                    'name_en' => $locality['name_en'],
                    'is_provisional' => true,
                    'is_published' => true,
                    'sort_order' => $locality['sort_order'],
                ]
            );
        }
    }
}
