<?php

namespace App\Policies;

use App\Models\UserAccount;
use App\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function view(UserAccount $user, Warehouse $warehouse): bool
    {
        return $this->viewAny($user);
    }

    public function create(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(UserAccount $user, Warehouse $warehouse): bool
    {
        return $this->viewAny($user);
    }

    public function delete(UserAccount $user, Warehouse $warehouse): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN);
    }
}
