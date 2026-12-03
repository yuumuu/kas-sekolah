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
        return $user->isBendahara();
    }

    public function update(User $user, ReportTemplate $reportTemplate): bool
    {
        return $user->isBendahara();
    }

    public function delete(User $user, ReportTemplate $reportTemplate): bool
    {
        return $user->isBendahara();
    }
}
