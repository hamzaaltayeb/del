<?php

namespace App\Policies;

use App\Models\FacilityDepartment;
use App\Models\HealthFacility;
use App\Models\UserAccount;

class FacilityDepartmentPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function manage(UserAccount $user, HealthFacility $facility, ?FacilityDepartment $department = null): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($department !== null && $department->facility_id !== $facility->id) {
            return false;
        }

        return true;
    }

    public function delete(UserAccount $user, HealthFacility $facility, FacilityDepartment $department): bool
    {
        return $user->is_active
            && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN)
            && $department->facility_id === $facility->id;
    }
}
