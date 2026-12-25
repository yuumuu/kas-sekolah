<?php

namespace App\Policies;

use App\Models\FundSource;
use App\Models\User;

class FundSourcePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManageBookkeeping();
    }

    public function update(User $user, FundSource $fundSource): bool
    {
        return $user->canManageBookkeeping();
    }

    public function delete(User $user, FundSource $fundSource): bool
    {
        return $user->canManageBookkeeping();
    }
}
