<?php

namespace Database\Seeders;

use App\Models\DiagnosticTestCatalog;
use Illuminate\Database\Seeder;

class DiagnosticTestCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tests = [
            ['code' => 'LAB_CBC', 'name_ar' => 'صورة دم كاملة', 'name_en' => 'Complete Blood Count (CBC)', 'category' => 'LABORATORY'],
            ['code' => 'LAB_MALARIA_BFFM', 'name_ar' => 'فحص الملاريا (مسحة دم)', 'name_en' => 'Malaria Blood Film (BFFM)', 'category' => 'LABORATORY'],
            ['code' => 'LAB_RFT', 'name_ar' => 'وظائف الكلى', 'name_en' => 'Renal Function Tests (RFT)', 'category' => 'LABORATORY'],
            ['code' => 'LAB_LFT', 'name_ar' => 'وظائف الكبد', 'name_en' => 'Liver Function Tests (LFT)', 'category' => 'LABORATORY'],
            ['code' => 'LAB_BLOOD_GLUCOSE', 'name_ar' => 'فحص سكر الدم', 'name_en' => 'Blood Glucose', 'category' => 'LABORATORY'],
            ['code' => 'RAD_CHEST_XRAY', 'name_ar' => 'أشعة سينية للصدر', 'name_en' => 'Chest X-Ray', 'category' => 'RADIOLOGY'],
            ['code' => 'US_ABDOMINAL', 'name_ar' => 'موجات فوق صوتية للبطن', 'name_en' => 'Abdominal Ultrasound', 'category' => 'ULTRASOUND'],
            ['code' => 'US_OBSTETRIC', 'name_ar' => 'موجات فوق صوتية للتوليد', 'name_en' => 'Obstetric Ultrasound', 'category' => 'ULTRASOUND'],
        ];

        foreach ($tests as $test) {
            DiagnosticTestCatalog::updateOrCreate(
                ['code' => $test['code']],
                [
                    'name_ar' => $test['name_ar'],
                    'name_en' => $test['name_en'],
                    'category' => $test['category'],
                    'is_published' => true,
                ]
            );
        }
    }
}
