<?php

namespace App\Policies;

use App\Models\HealthFacility;
use App\Models\UserAccount;

class HealthFacilityPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function view(UserAccount $user, HealthFacility $facility): bool
    {
        return $this->viewAny($user);
    }

    public function create(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(UserAccount $user, HealthFacility $facility): bool
    {
        return $this->viewAny($user);
    }

    public function publish(UserAccount $user, HealthFacility $facility): bool
    {
        return $this->viewAny($user);
    }

    public function archive(UserAccount $user, HealthFacility $facility): bool
    {
        return $this->viewAny($user);
    }

    public function delete(UserAccount $user, HealthFacility $facility): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN);
    }
}
