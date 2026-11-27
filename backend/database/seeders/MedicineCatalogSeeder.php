<?php

namespace Database\Seeders;

use App\Models\MedicineCatalog;
use Illuminate\Database\Seeder;

class MedicineCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $medicines = [
            ['code' => 'MED_PARACETAMOL_500', 'generic_name_ar' => 'باراسيتامول', 'generic_name_en' => 'Paracetamol', 'dosage_form' => 'Tablet', 'strength' => '500 mg'],
            ['code' => 'MED_AMOXICILLIN_500', 'generic_name_ar' => 'أموكسيسيلين', 'generic_name_en' => 'Amoxicillin', 'dosage_form' => 'Capsule', 'strength' => '500 mg'],
            ['code' => 'MED_ARTEMETHER_LUMEFANTRINE', 'generic_name_ar' => 'أرتيميثر + لوميفانترين', 'generic_name_en' => 'Artemether + Lumefantrine', 'dosage_form' => 'Tablet', 'strength' => '20/120 mg'],
            ['code' => 'MED_ORS_SACHET', 'generic_name_ar' => 'أملاح الإرواء الفموي', 'generic_name_en' => 'Oral Rehydration Salts (ORS)', 'dosage_form' => 'Powder Sachet', 'strength' => '20.5 g/L'],
            ['code' => 'MED_CEFTRIAXONE_1G', 'generic_name_ar' => 'سيفترياكسون', 'generic_name_en' => 'Ceftriaxone', 'dosage_form' => 'Injection', 'strength' => '1 g'],
            ['code' => 'MED_INSULIN_REGULAR', 'generic_name_ar' => 'أنسولين منتظم', 'generic_name_en' => 'Insulin (Regular)', 'dosage_form' => 'Injection', 'strength' => '100 IU/mL'],
        ];

        foreach ($medicines as $medicine) {
            MedicineCatalog::updateOrCreate(
                ['code' => $medicine['code']],
                [
                    'generic_name_ar' => $medicine['generic_name_ar'],
                    'generic_name_en' => $medicine['generic_name_en'],
                    'dosage_form' => $medicine['dosage_form'],
                    'strength' => $medicine['strength'],
                    'is_published' => true,
                ]
            );
        }
    }
}
