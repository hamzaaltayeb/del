<?php

use App\Http\Controllers\Api\V1\AdminAuditController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FacilityController;
use App\Http\Controllers\Api\V1\FacilityDepartmentController;
use App\Http\Controllers\Api\V1\FacilityEquipmentController;
use App\Http\Controllers\Api\V1\FacilityImageController;
use App\Http\Controllers\Api\V1\FacilityNeedController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\PublicFacilityController;
use App\Http\Controllers\Api\V1\ReferenceController;
use App\Http\Controllers\Api\V1\StaffAssignmentController;
use App\Http\Controllers\Api\V1\StaffMemberController;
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

    Route::prefix('public')->middleware('throttle:120,1')->scopeBindings()->group(function (): void {
        Route::get('/facilities', [PublicFacilityController::class, 'index']);
        Route::get('/facilities/{facility}', [PublicFacilityController::class, 'show']);
        Route::get('/facilities/{facility}/images/{image}', [PublicFacilityController::class, 'showImage']);
    });

    Route::middleware(['jwt.auth', 'throttle:120,1'])->scopeBindings()->group(function (): void {
        Route::get('/facilities', [FacilityController::class, 'index']);
        Route::post('/facilities', [FacilityController::class, 'store']);
        Route::get('/facilities/{facility}', [FacilityController::class, 'show']);
        Route::match(['put', 'patch'], '/facilities/{facility}', [FacilityController::class, 'update']);
        Route::post('/facilities/{facility}/publish', [FacilityController::class, 'publish']);
        Route::post('/facilities/{facility}/archive', [FacilityController::class, 'archive']);
        Route::delete('/facilities/{facility}', [FacilityController::class, 'destroy']);

        Route::get('/facilities/{facility}/departments', [FacilityDepartmentController::class, 'index']);
        Route::post('/facilities/{facility}/departments', [FacilityDepartmentController::class, 'store']);
        Route::match(['put', 'patch'], '/facilities/{facility}/departments/{facilityDepartment}', [FacilityDepartmentController::class, 'update']);
        Route::delete('/facilities/{facility}/departments/{facilityDepartment}', [FacilityDepartmentController::class, 'destroy']);

        Route::get('/facilities/{facility}/equipment', [FacilityEquipmentController::class, 'index']);
        Route::post('/facilities/{facility}/equipment', [FacilityEquipmentController::class, 'store']);
        Route::match(['put', 'patch'], '/facilities/{facility}/equipment/{equipment}', [FacilityEquipmentController::class, 'update']);
        Route::delete('/facilities/{facility}/equipment/{equipment}', [FacilityEquipmentController::class, 'destroy']);

        Route::get('/facilities/{facility}/images', [FacilityImageController::class, 'index']);
        Route::post('/facilities/{facility}/images', [FacilityImageController::class, 'store']);
        Route::get('/facilities/{facility}/images/{image}/file', [FacilityImageController::class, 'showFile']);
        Route::match(['put', 'patch'], '/facilities/{facility}/images/{image}', [FacilityImageController::class, 'update']);
        Route::post('/facilities/{facility}/images/{image}/replace', [FacilityImageController::class, 'replace']);
        Route::delete('/facilities/{facility}/images/{image}', [FacilityImageController::class, 'destroy']);

        Route::get('/facilities/{facility}/needs', [FacilityNeedController::class, 'index']);
        Route::post('/facilities/{facility}/needs', [FacilityNeedController::class, 'store']);
        Route::match(['put', 'patch'], '/facilities/{facility}/needs/{need}', [FacilityNeedController::class, 'update']);
        Route::delete('/facilities/{facility}/needs/{need}', [FacilityNeedController::class, 'destroy']);

        Route::get('/staff', [StaffMemberController::class, 'index']);
        Route::post('/staff', [StaffMemberController::class, 'store']);
        Route::get('/staff/{staffMember}', [StaffMemberController::class, 'show']);
        Route::match(['put', 'patch'], '/staff/{staffMember}', [StaffMemberController::class, 'update']);
        Route::delete('/staff/{staffMember}', [StaffMemberController::class, 'destroy']);

        Route::get('/staff-assignments', [StaffAssignmentController::class, 'index']);
        Route::post('/staff-assignments', [StaffAssignmentController::class, 'store']);
        Route::match(['put', 'patch'], '/staff-assignments/{staffAssignment}', [StaffAssignmentController::class, 'update']);
        Route::post('/staff-assignments/{staffAssignment}/end', [StaffAssignmentController::class, 'end']);
    });

    Route::prefix('admin')->middleware(['jwt.auth', 'role:SYSTEM_ADMIN'])->group(function (): void {
        Route::get('/audit-logs', [AdminAuditController::class, 'index']);
    });
});
