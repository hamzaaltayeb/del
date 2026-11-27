<?php

namespace App\Policies;

use App\Models\FacilityEquipment;
use App\Models\HealthFacility;
use App\Models\UserAccount;

class FacilityEquipmentPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function create(UserAccount $user, HealthFacility $facility): bool
    {
        return $this->viewAny($user);
    }

    public function update(UserAccount $user, FacilityEquipment $equipment, HealthFacility $facility): bool
    {
        return $this->viewAny($user) && $equipment->facility_id === $facility->id;
    }

    public function delete(UserAccount $user, FacilityEquipment $equipment, HealthFacility $facility): bool
    {
        return $user->is_active
            && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN)
            && $equipment->facility_id === $facility->id;
    }
}
