<?php

use App\Http\Controllers\Api\V1\AdminAuditController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ReferenceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->middleware('throttle:60,1');

    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware(['throttle:10,1', 'csrf.origin']);
        Route::post('/refresh', [AuthController::class, 'refresh'])
            ->middleware(['throttle:30,1', 'csrf.origin']);
        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware(['jwt.auth', 'csrf.origin']);
        Route::get('/me', [AuthController::class, 'me'])
            ->middleware('jwt.auth');
    });

    Route::prefix('reference')->middleware('throttle:120,1')->group(function (): void {
        Route::get('/localities', [ReferenceController::class, 'localities']);
        Route::get('/departments', [ReferenceController::class, 'departments']);
        Route::get('/indicators', [ReferenceController::class, 'indicators']);
        Route::get('/diagnostic-tests', [ReferenceController::class, 'diagnosticTests']);
        Route::get('/medicines', [ReferenceController::class, 'medicines']);
    });

    Route::prefix('admin')->middleware(['jwt.auth', 'role:SYSTEM_ADMIN'])->group(function (): void {
        Route::get('/audit-logs', [AdminAuditController::class, 'index']);
    });
});
