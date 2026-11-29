<?php

namespace App\Policies;

use App\Models\FacilityDiagnosticTest;
use App\Models\HealthFacility;
use App\Models\UserAccount;

class FacilityDiagnosticTestPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function manage(UserAccount $user, HealthFacility $facility, ?FacilityDiagnosticTest $test = null): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($test !== null && $test->facility_id !== $facility->id) {
            return false;
        }

        return true;
    }

    public function delete(UserAccount $user, HealthFacility $facility, FacilityDiagnosticTest $test): bool
    {
        return $user->is_active
            && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN)
            && $test->facility_id === $facility->id;
    }
}
