<?php

namespace Database\Seeders;

use App\Models\StatisticalIndicator;
use Illuminate\Database\Seeder;

class StatisticalIndicatorSeeder extends Seeder
{
    public function run(): void
    {
        $outpatient = StatisticalIndicator::updateOrCreate(
            ['code' => 'OUTPATIENT_VISITS_TOTAL'],
            [
                'name_ar' => 'إجمالي زيارات العيادات الخارجية',
                'name_en' => 'Total Outpatient Visits',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_BOTH_PERMITTED,
                'parent_indicator_id' => null,
                'unit' => 'visits',
                'is_published' => true,
                'sort_order' => 1,
            ]
        );

        $surgeriesTotal = StatisticalIndicator::updateOrCreate(
            ['code' => 'SURGERIES_TOTAL'],
            [
                'name_ar' => 'إجمالي العمليات الجراحية',
                'name_en' => 'Total Surgeries',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'procedures',
                'is_published' => true,
                'sort_order' => 5,
            ]
        );

        $deliveriesTotal = StatisticalIndicator::updateOrCreate(
            ['code' => 'DELIVERIES_TOTAL'],
            [
                'name_ar' => 'إجمالي الولادات',
                'name_en' => 'Total Deliveries',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'deliveries',
                'is_published' => true,
                'sort_order' => 8,
            ]
        );

        $others = [
            [
                'code' => 'EMERGENCY_CASES_TOTAL',
                'name_ar' => 'حالات الطوارئ',
                'name_en' => 'Emergency Cases',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'cases',
                'sort_order' => 2,
            ],
            [
                'code' => 'ADMISSIONS_TOTAL',
                'name_ar' => 'حالات التنويم (الدخول)',
                'name_en' => 'Inpatient Admissions',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_FACILITY_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'admissions',
                'sort_order' => 3,
            ],
            [
                'code' => 'DISCHARGES_TOTAL',
                'name_ar' => 'حالات الخروج',
                'name_en' => 'Inpatient Discharges',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_FACILITY_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'discharges',
                'sort_order' => 4,
            ],
            [
                'code' => 'MAJOR_SURGERIES',
                'name_ar' => 'العمليات الكبرى',
                'name_en' => 'Major Surgeries',
                'aggregation_role' => StatisticalIndicator::ROLE_SUBSET_BREAKDOWN,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => $surgeriesTotal->id,
                'unit' => 'procedures',
                'sort_order' => 6,
            ],
            [
                'code' => 'MINOR_SURGERIES',
                'name_ar' => 'العمليات الصغرى',
                'name_en' => 'Minor Surgeries',
                'aggregation_role' => StatisticalIndicator::ROLE_SUBSET_BREAKDOWN,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => $surgeriesTotal->id,
                'unit' => 'procedures',
                'sort_order' => 7,
            ],
            [
                'code' => 'NORMAL_DELIVERIES',
                'name_ar' => 'الولادات الطبيعية',
                'name_en' => 'Normal Deliveries',
                'aggregation_role' => StatisticalIndicator::ROLE_SUBSET_BREAKDOWN,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => $deliveriesTotal->id,
                'unit' => 'deliveries',
                'sort_order' => 9,
            ],
            [
                'code' => 'CESAREAN_DELIVERIES',
                'name_ar' => 'الولادات القيصرية',
                'name_en' => 'Cesarean Deliveries',
                'aggregation_role' => StatisticalIndicator::ROLE_SUBSET_BREAKDOWN,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => $deliveriesTotal->id,
                'unit' => 'deliveries',
                'sort_order' => 10,
            ],
            [
                'code' => 'PEDIATRIC_CASES_TOTAL',
                'name_ar' => 'حالات الأطفال',
                'name_en' => 'Pediatric Cases',
                'aggregation_role' => StatisticalIndicator::ROLE_SUBSET_BREAKDOWN,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => $outpatient->id,
                'unit' => 'cases',
                'sort_order' => 11,
            ],
            [
                'code' => 'ICU_CASES_TOTAL',
                'name_ar' => 'حالات العناية المكثفة',
                'name_en' => 'ICU Cases',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'cases',
                'sort_order' => 12,
            ],
            [
                'code' => 'LAB_TESTS_TOTAL',
                'name_ar' => 'الفحوصات المعملية',
                'name_en' => 'Laboratory Tests',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'tests',
                'sort_order' => 13,
            ],
            [
                'code' => 'XRAY_EXAMS_TOTAL',
                'name_ar' => 'فحوصات الأشعة السينية',
                'name_en' => 'X-Ray Examinations',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'exams',
                'sort_order' => 14,
            ],
            [
                'code' => 'ULTRASOUND_EXAMS_TOTAL',
                'name_ar' => 'فحوصات الموجات فوق الصوتية',
                'name_en' => 'Ultrasound Examinations',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'exams',
                'sort_order' => 15,
            ],
            [
                'code' => 'BLOOD_UNITS_ISSUED',
                'name_ar' => 'وحدات الدم المنصرفة',
                'name_en' => 'Blood Units Issued',
                'aggregation_role' => StatisticalIndicator::ROLE_PRIMARY_TOTAL,
                'reporting_level' => StatisticalIndicator::LEVEL_DEPARTMENT_ONLY,
                'parent_indicator_id' => null,
                'unit' => 'units',
                'sort_order' => 16,
            ],
        ];

        foreach ($others as $indicator) {
            StatisticalIndicator::updateOrCreate(
                ['code' => $indicator['code']],
                [
                    'name_ar' => $indicator['name_ar'],
                    'name_en' => $indicator['name_en'],
                    'aggregation_role' => $indicator['aggregation_role'],
                    'reporting_level' => $indicator['reporting_level'],
                    'parent_indicator_id' => $indicator['parent_indicator_id'],
                    'unit' => $indicator['unit'],
                    'is_published' => true,
                    'sort_order' => $indicator['sort_order'],
                ]
            );
        }
    }
}
