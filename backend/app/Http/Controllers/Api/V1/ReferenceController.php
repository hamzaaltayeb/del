<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DepartmentCatalog;
use App\Models\DiagnosticTestCatalog;
use App\Models\Locality;
use App\Models\MedicineCatalog;
use App\Models\StatisticalIndicator;
use Illuminate\Http\JsonResponse;

class ReferenceController extends Controller
{
    public function localities(): JsonResponse
    {
        $items = Locality::where('is_published', true)
            ->orderBy('sort_order')
            ->get(['id', 'code', 'name_ar', 'name_en', 'is_provisional']);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function departments(): JsonResponse
    {
        $items = DepartmentCatalog::where('is_published', true)
            ->orderBy('sort_order')
            ->get(['id', 'code', 'name_ar', 'name_en', 'sort_order']);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function indicators(): JsonResponse
    {
        $items = StatisticalIndicator::where('is_published', true)
            ->orderBy('sort_order')
            ->get([
                'id',
                'code',
                'name_ar',
                'name_en',
                'aggregation_role',
                'reporting_level',
                'unit',
            ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function diagnosticTests(): JsonResponse
    {
        $items = DiagnosticTestCatalog::where('is_published', true)
            ->orderBy('category')
            ->orderBy('id')
            ->get(['id', 'code', 'name_ar', 'name_en', 'category']);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function medicines(): JsonResponse
    {
        $items = MedicineCatalog::where('is_published', true)
            ->orderBy('id')
            ->get([
                'id',
                'code',
                'generic_name_ar',
                'generic_name_en',
                'dosage_form',
                'strength',
            ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }
}
