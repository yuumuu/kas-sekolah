<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageBookkeeping();
    }

    public function create(User $user): bool
    {
        return $user->canManageBookkeeping();
    }

    public function update(User $user, User $model): bool
    {
        return $user->canManageBookkeeping();
    }

    public function delete(User $user, User $model): bool
    {
        return $user->canManageBookkeeping();
    }
}
