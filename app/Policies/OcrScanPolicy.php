<?php

namespace App\Policies;

use App\Models\OcrScan;
use App\Models\User;

class OcrScanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageBookkeeping();
    }

    public function view(User $user, OcrScan $ocrScan): bool
    {
        return $user->canManageBookkeeping();
    }

    public function create(User $user): bool
    {
        return $user->canManageBookkeeping();
    }

    public function confirm(User $user, OcrScan $ocrScan): bool
    {
        return $user->canManageBookkeeping();
    }

    public function delete(User $user, OcrScan $ocrScan): bool
    {
        return $user->canManageBookkeeping();
    }
}
