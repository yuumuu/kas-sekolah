<?php

namespace App\Policies;

use App\Models\AccountingPeriod;
use App\Models\User;

class AccountingPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user, ?AccountingPeriod $period = null): bool
    {
        return $user->canManageBookkeeping();
    }
}
