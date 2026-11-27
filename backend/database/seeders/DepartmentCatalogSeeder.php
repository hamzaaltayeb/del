<?php

namespace Database\Seeders;

use App\Models\DepartmentCatalog;
use Illuminate\Database\Seeder;

class DepartmentCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['code' => 'EMERGENCY_TRAUMA', 'name_ar' => 'الطوارئ والإصابات', 'name_en' => 'Emergency & Trauma', 'sort_order' => 1],
            ['code' => 'PEDIATRICS_NURSERY', 'name_ar' => 'الأطفال والحضانة', 'name_en' => 'Pediatrics & Nursery/Incubator', 'sort_order' => 2],
            ['code' => 'INTERNAL_MEDICINE_INPATIENT', 'name_ar' => 'الباطنية والتنويم', 'name_en' => 'Internal Medicine & Inpatient', 'sort_order' => 3],
            ['code' => 'OPERATIONS_SURGERY', 'name_ar' => 'العمليات والجراحة', 'name_en' => 'Operations / Surgery', 'sort_order' => 4],
            ['code' => 'OBSTETRICS_GYNECOLOGY', 'name_ar' => 'النساء والتوليد', 'name_en' => 'Obstetrics & Gynecology', 'sort_order' => 5],
            ['code' => 'DENTISTRY', 'name_ar' => 'الأسنان', 'name_en' => 'Dentistry', 'sort_order' => 6],
            ['code' => 'ENT', 'name_ar' => 'الأنف والأذن والحنجرة', 'name_en' => 'ENT', 'sort_order' => 7],
            ['code' => 'DERMATOLOGY', 'name_ar' => 'الأمراض الجلدية', 'name_en' => 'Dermatology', 'sort_order' => 8],
            ['code' => 'PHYSIOTHERAPY', 'name_ar' => 'العلاج الطبيعي', 'name_en' => 'Physiotherapy', 'sort_order' => 9],
            ['code' => 'BLOOD_BANK', 'name_ar' => 'بنك الدم', 'name_en' => 'Blood Bank', 'sort_order' => 10],
            ['code' => 'ICU', 'name_ar' => 'العناية المكثفة', 'name_en' => 'ICU', 'sort_order' => 11],
            ['code' => 'PHARMACY', 'name_ar' => 'الصيدلية', 'name_en' => 'Pharmacy', 'sort_order' => 12],
            ['code' => 'LABORATORIES', 'name_ar' => 'المعامل', 'name_en' => 'Laboratories', 'sort_order' => 13],
            ['code' => 'RADIOLOGY_ULTRASOUND', 'name_ar' => 'الأشعة والموجات فوق الصوتية', 'name_en' => 'Radiology & Ultrasound', 'sort_order' => 14],
            ['code' => 'OXYGEN', 'name_ar' => 'الأكسجين', 'name_en' => 'Oxygen', 'sort_order' => 15],
        ];

        foreach ($departments as $department) {
            DepartmentCatalog::updateOrCreate(
                ['code' => $department['code']],
                [
                    'name_ar' => $department['name_ar'],
                    'name_en' => $department['name_en'],
                    'sort_order' => $department['sort_order'],
                    'is_published' => true,
                ]
            );
        }
    }
}
