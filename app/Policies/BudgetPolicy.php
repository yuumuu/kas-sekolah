<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;

class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Budget $budget): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManageBookkeeping();
    }

    public function update(User $user, Budget $budget): bool
    {
        return $user->canManageBookkeeping();
    }

    public function delete(User $user, Budget $budget): bool
    {
        return $user->canManageBookkeeping();
    }
}
