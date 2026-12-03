<?php

namespace App\Policies;

use App\Models\AppSetting;
use App\Models\User;

class AppSettingPolicy
{
    public function view(User $user, AppSetting $appSetting): bool
    {
        return $user->isBendahara();
    }

    public function update(User $user, AppSetting $appSetting): bool
    {
        return $user->isBendahara();
    }
}
