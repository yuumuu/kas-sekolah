<?php

namespace App\Policies;

use App\Models\SchoolProfile;
use App\Models\User;

class SchoolProfilePolicy
{
    public function view(User $user, SchoolProfile $schoolProfile): bool
    {
        return true;
    }

    public function update(User $user, SchoolProfile $schoolProfile): bool
    {
        return $user->canManageBookkeeping();
    }
}
