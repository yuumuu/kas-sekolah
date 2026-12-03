<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * FR-AUD-03: Layanan pencatatan audit log append-only.
 */
class AuditService
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        ?User $actor,
        Model $entity,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ip = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $actor?->id,
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => (int) $entity->getKey(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip' => $ip,
            'created_at' => now(),
        ]);
    }
}
