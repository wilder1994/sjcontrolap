<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Weapon;

class WeaponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessModule(User::MODULE_WEAPONS);
    }

    public function view(User $user, Weapon $weapon): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->canAccessModule(User::MODULE_WEAPONS)) {
            return false;
        }

        return $user->canAccessClient($weapon->activeClientAssignment?->client_id);
    }

    public function assignToClient(User $user, Weapon $weapon): bool
    {
        return $this->canManageOperationalDestination($user, $weapon);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Weapon $weapon): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Weapon $weapon): bool
    {
        return $user->isAdmin();
    }

    private function canManageOperationalDestination(User $user, Weapon $weapon): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->canAccessModule(User::MODULE_WEAPONS) || !$user->canAccessModule(User::MODULE_CLIENTS)) {
            return false;
        }

        if (!$user->isResponsibleLevelOne()) {
            return false;
        }

        $clientId = $weapon->activeClientAssignment?->client_id;

        if (!$clientId) {
            return false;
        }

        return $user->canAccessClient($clientId)
            && $weapon->activeClientAssignment?->responsible_user_id === $user->id;
    }
}
