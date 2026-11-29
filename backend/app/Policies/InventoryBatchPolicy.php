<?php

namespace App\Policies;

use App\Models\InventoryBatch;
use App\Models\UserAccount;

class InventoryBatchPolicy
{
    public function viewAny(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER);
    }

    public function receive(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function issue(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function recordMovement(UserAccount $user, InventoryBatch $batch): bool
    {
        return $this->viewAny($user);
    }

    public function adjust(UserAccount $user, InventoryBatch $batch): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN);
    }

    public function cancelTransfer(UserAccount $user): bool
    {
        return $this->viewAny($user);
    }

    public function issueCrossFacilityEmergency(UserAccount $user): bool
    {
        return $user->is_active && $user->hasRole(UserAccount::ROLE_SYSTEM_ADMIN);
    }
}
