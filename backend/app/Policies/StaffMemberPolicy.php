<?php

namespace App\Policies;

use App\Models\StaffMember;
use App\Models\UserAccount;

class StaffMemberPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function view(UserAccount $user, StaffMember $staff): bool
    {
        return $this->viewAny($user);
    }

    public function create(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(UserAccount $user, StaffMember $staff): bool
    {
        return $this->viewAny($user);
    }

    public function delete(UserAccount $user, StaffMember $staff): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN);
    }
}
