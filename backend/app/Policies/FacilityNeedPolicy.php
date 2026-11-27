<?php

namespace App\Policies;

use App\Models\FacilityNeed;
use App\Models\HealthFacility;
use App\Models\UserAccount;

class FacilityNeedPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function create(UserAccount $user, HealthFacility $facility): bool
    {
        return $this->viewAny($user);
    }

    public function update(UserAccount $user, FacilityNeed $need, HealthFacility $facility): bool
    {
        return $this->viewAny($user) && $need->facility_id === $facility->id;
    }

    public function delete(UserAccount $user, FacilityNeed $need, HealthFacility $facility): bool
    {
        return $user->is_active
            && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN)
            && $need->facility_id === $facility->id;
    }
}
