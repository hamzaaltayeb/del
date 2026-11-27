<?php

namespace App\Policies;

use App\Models\FacilityImage;
use App\Models\HealthFacility;
use App\Models\UserAccount;

class FacilityImagePolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function viewFile(UserAccount $user, FacilityImage $image, HealthFacility $facility): bool
    {
        return $this->viewAny($user) && $image->facility_id === $facility->id;
    }

    public function upload(UserAccount $user, HealthFacility $facility): bool
    {
        return $this->viewAny($user);
    }

    public function update(UserAccount $user, FacilityImage $image, HealthFacility $facility): bool
    {
        return $this->viewAny($user) && $image->facility_id === $facility->id;
    }

    public function delete(UserAccount $user, FacilityImage $image, HealthFacility $facility): bool
    {
        return $user->is_active
            && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN)
            && $image->facility_id === $facility->id;
    }
}
