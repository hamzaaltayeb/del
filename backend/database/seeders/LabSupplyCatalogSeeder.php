<?php

namespace Database\Seeders;

use App\Models\LabSupplyCatalog;
use Illuminate\Database\Seeder;

class LabSupplyCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'LAB_SUP_CBC_REAGENT', 'name_ar' => 'كاشف صورة الدم الكاملة', 'name_en' => 'CBC Hematology Reagent Pack', 'category' => 'REAGENT', 'unit_of_measure' => 'KIT'],
            ['code' => 'LAB_SUP_MALARIA_RDT', 'name_ar' => 'شرائح الفحص السريع للملاريا', 'name_en' => 'Malaria Rapid Diagnostic Test (RDT)', 'category' => 'KIT', 'unit_of_measure' => 'BOX'],
            ['code' => 'LAB_SUP_GIEMSA_STAIN', 'name_ar' => 'صبغة جيمزا', 'name_en' => 'Giemsa Stain Solution', 'category' => 'REAGENT', 'unit_of_measure' => 'BOTTLE'],
            ['code' => 'LAB_SUP_GLUCOSE_REAGENT', 'name_ar' => 'كاشف سكر الدم', 'name_en' => 'Glucose Enzymatic Reagent', 'category' => 'REAGENT', 'unit_of_measure' => 'KIT'],
            ['code' => 'LAB_SUP_VACUTAINER_EDTA', 'name_ar' => 'أنابيب سحب دم EDTA', 'name_en' => 'EDTA Blood Collection Tubes', 'category' => 'CONSUMABLE', 'unit_of_measure' => 'BOX'],
        ];

        foreach ($items as $item) {
            LabSupplyCatalog::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name_ar' => $item['name_ar'],
                    'name_en' => $item['name_en'],
                    'category' => $item['category'],
                    'unit_of_measure' => $item['unit_of_measure'],
                    'is_published' => true,
                ]
            );
        }
    }
}
