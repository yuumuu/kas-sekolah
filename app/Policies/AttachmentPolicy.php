<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        // Draf foto OCR yang belum dikonfirmasi hanya boleh dilihat bendahara (BR-09, Lampiran A).
        if ($attachment->transaction_id === null && $attachment->ocr_scan_id !== null) {
            return $user->canManageBookkeeping();
        }

        return true;
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $user->canManageBookkeeping();
    }
}
