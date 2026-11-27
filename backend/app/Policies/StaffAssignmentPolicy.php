<?php

namespace App\Policies;

use App\Models\StaffAssignment;
use App\Models\UserAccount;

class StaffAssignmentPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function create(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(UserAccount $user, StaffAssignment $assignment): bool
    {
        return $this->viewAny($user);
    }

    public function end(UserAccount $user, StaffAssignment $assignment): bool
    {
        return $this->viewAny($user);
    }
}
