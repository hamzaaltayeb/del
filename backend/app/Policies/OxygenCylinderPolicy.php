<?php

namespace App\Policies;

use App\Models\OxygenCylinder;
use App\Models\UserAccount;

class OxygenCylinderPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function create(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function operate(UserAccount $user, OxygenCylinder $cylinder): bool
    {
        return $this->viewAny($user);
    }

    public function adjust(UserAccount $user, OxygenCylinder $cylinder): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN);
    }
}
