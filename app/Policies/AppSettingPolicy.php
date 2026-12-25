<?php

namespace App\Policies;

use App\Models\AppSetting;
use App\Models\User;

class AppSettingPolicy
{
    public function view(User $user, AppSetting $setting): bool
    {
        return $user->canManageBookkeeping();
    }

    public function update(User $user, AppSetting $setting): bool
    {
        return $user->canManageBookkeeping();
    }

    public function manageSystem(User $user, AppSetting $setting): bool
    {
        return $user->isAdmin();
    }
}
