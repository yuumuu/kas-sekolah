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
        return $user->isBendahara();
    }

    public function update(User $user, FundSource $fundSource): bool
    {
        return $user->isBendahara();
    }

    public function delete(User $user, FundSource $fundSource): bool
    {
        return $user->isBendahara();
    }
}
