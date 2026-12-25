<?php

namespace App\Policies;

use App\Models\ReportTemplate;
use App\Models\User;

class ReportTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManageBookkeeping();
    }

    public function update(User $user, ReportTemplate $reportTemplate): bool
    {
        return $user->canManageBookkeeping();
    }

    public function delete(User $user, ReportTemplate $reportTemplate): bool
    {
        return $user->canManageBookkeeping();
    }
}
