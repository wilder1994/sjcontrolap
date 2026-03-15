<?php

namespace App\Policies;

use App\Models\PatrolShift;
use App\Models\User;

class PatrolShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessModule(User::MODULE_PATROL);
    }

    public function view(User $user, PatrolShift $shift): bool
    {
        if (!$user->canAccessModule(User::MODULE_PATROL)) {
            return false;
        }

        return $user->isAdmin() || $user->isAuditor() || $shift->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canAccessModule(User::MODULE_PATROL) && !$user->isAuditor();
    }

    public function update(User $user, PatrolShift $shift): bool
    {
        return $user->canAccessModule(User::MODULE_PATROL)
            && ($user->isAdmin() || $shift->user_id === $user->id);
    }
}
