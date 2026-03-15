<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessModule(User::MODULE_CLIENTS);
    }

    public function view(User $user, Client $client): bool
    {
        return $user->canAccessModule(User::MODULE_CLIENTS)
            && $user->canAccessClient($client->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Client $client): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->isAdmin();
    }
}
