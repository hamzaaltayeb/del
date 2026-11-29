<?php

namespace App\Providers;

use App\Models\FacilityDepartment;
use App\Models\FacilityDiagnosticTest;
use App\Models\FacilityEquipment;
use App\Models\FacilityImage;
use App\Models\FacilityNeed;
use App\Models\HealthFacility;
use App\Models\InventoryBatch;
use App\Models\OxygenCylinder;
use App\Models\StaffAssignment;
use App\Models\StaffMember;
use App\Models\Warehouse;
use App\Policies\FacilityDepartmentPolicy;
use App\Policies\FacilityDiagnosticTestPolicy;
use App\Policies\FacilityEquipmentPolicy;
use App\Policies\FacilityImagePolicy;
use App\Policies\FacilityNeedPolicy;
use App\Policies\HealthFacilityPolicy;
use App\Policies\InventoryBatchPolicy;
use App\Policies\OxygenCylinderPolicy;
use App\Policies\StaffAssignmentPolicy;
use App\Policies\StaffMemberPolicy;
use App\Policies\WarehousePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(HealthFacility::class, HealthFacilityPolicy::class);
        Gate::policy(FacilityDepartment::class, FacilityDepartmentPolicy::class);
        Gate::policy(StaffMember::class, StaffMemberPolicy::class);
        Gate::policy(StaffAssignment::class, StaffAssignmentPolicy::class);
        Gate::policy(FacilityEquipment::class, FacilityEquipmentPolicy::class);
        Gate::policy(FacilityImage::class, FacilityImagePolicy::class);
        Gate::policy(FacilityNeed::class, FacilityNeedPolicy::class);
        Gate::policy(Warehouse::class, WarehousePolicy::class);
        Gate::policy(InventoryBatch::class, InventoryBatchPolicy::class);
        Gate::policy(FacilityDiagnosticTest::class, FacilityDiagnosticTestPolicy::class);
        Gate::policy(OxygenCylinder::class, OxygenCylinderPolicy::class);
    }
}
