<?php

namespace App\Policies;

use App\Models\OcrScan;
use App\Models\User;

class OcrScanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBendahara();
    }

    public function view(User $user, OcrScan $ocrScan): bool
    {
        return $user->isBendahara();
    }

    public function create(User $user): bool
    {
        return $user->isBendahara();
    }

    public function confirm(User $user, OcrScan $ocrScan): bool
    {
        return $user->isBendahara();
    }

    public function delete(User $user, OcrScan $ocrScan): bool
    {
        return $user->isBendahara();
    }
}
