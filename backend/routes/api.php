<?php

use App\Http\Controllers\Api\V1\AdminAuditController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FacilityController;
use App\Http\Controllers\Api\V1\FacilityDepartmentController;
use App\Http\Controllers\Api\V1\FacilityEquipmentController;
use App\Http\Controllers\Api\V1\FacilityImageController;
use App\Http\Controllers\Api\V1\FacilityLabController;
use App\Http\Controllers\Api\V1\FacilityNeedController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\OxygenCylinderController;
use App\Http\Controllers\Api\V1\PublicFacilityController;
use App\Http\Controllers\Api\V1\ReferenceController;
use App\Http\Controllers\Api\V1\StaffAssignmentController;
use App\Http\Controllers\Api\V1\StaffMemberController;
use App\Http\Controllers\Api\V1\WarehouseController;
use App\Http\Controllers\Api\V1\WarehouseTransferController;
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

        // Phase 3 — Warehouses, Pharmacy, Lab Supplies, Transfers & Stock Ledger
        Route::get('/warehouses', [WarehouseController::class, 'index']);
        Route::post('/warehouses', [WarehouseController::class, 'store']);
        Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show']);
        Route::match(['put', 'patch'], '/warehouses/{warehouse}', [WarehouseController::class, 'update']);
        Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy']);

        Route::get('/inventory/batches', [InventoryController::class, 'batches']);
        Route::get('/inventory/alerts', [InventoryController::class, 'alerts']);
        Route::post('/inventory/receive', [InventoryController::class, 'receive']);
        Route::post('/inventory/issue-fefo', [InventoryController::class, 'issueFefo']);
        Route::post('/inventory/batches/{batch}/movement', [InventoryController::class, 'recordMovement']);
        Route::get('/inventory/ledger', [InventoryController::class, 'ledger']);

        Route::get('/lab-supplies', [InventoryController::class, 'labSupplyCatalog']);
        Route::post('/lab-supplies', [InventoryController::class, 'storeLabSupplyCatalog']);
        Route::post('/medicines', [InventoryController::class, 'storeMedicineCatalog']);

        Route::get('/warehouse-transfers', [WarehouseTransferController::class, 'index']);
        Route::post('/warehouse-transfers', [WarehouseTransferController::class, 'store']);
        Route::post('/warehouse-transfers/{transfer}/confirm-receipt', [WarehouseTransferController::class, 'confirmReceipt']);
        Route::post('/warehouse-transfers/{transfer}/cancel', [WarehouseTransferController::class, 'cancel']);

        // Phase 3 — Facility Laboratory Configuration
        Route::get('/facilities/{facility}/lab-tests', [FacilityLabController::class, 'index']);
        Route::post('/facilities/{facility}/lab-tests', [FacilityLabController::class, 'store']);
        Route::match(['put', 'patch'], '/facilities/{facility}/lab-tests/{labTest}', [FacilityLabController::class, 'update']);
        Route::delete('/facilities/{facility}/lab-tests/{labTest}', [FacilityLabController::class, 'destroy']);

        // Phase 3 — Oxygen Cylinder Inventory & Lifecycle
        Route::get('/oxygen-cylinders', [OxygenCylinderController::class, 'index']);
        Route::post('/oxygen-cylinders', [OxygenCylinderController::class, 'store']);
        Route::get('/oxygen-cylinders/{cylinder}', [OxygenCylinderController::class, 'show']);
        Route::post('/oxygen-cylinders/{cylinder}/transition', [OxygenCylinderController::class, 'transition']);
    });

    Route::prefix('admin')->middleware(['jwt.auth', 'role:SYSTEM_ADMIN'])->group(function (): void {
        Route::get('/audit-logs', [AdminAuditController::class, 'index']);
    });
});
