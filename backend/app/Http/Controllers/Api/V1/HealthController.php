<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'ok';
        $httpCode = 200;

        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $dbStatus = 'unavailable';
            $httpCode = 503;
        }

        return response()->json([
            'success' => $httpCode === 200,
            'data' => [
                'status' => $httpCode === 200 ? 'ok' : 'degraded',
                'service' => 'nile-health-api',
                'version' => 'v1',
                'database' => $dbStatus,
                'timestamp' => now()->toIso8601String(),
            ],
        ], $httpCode);
    }
}
