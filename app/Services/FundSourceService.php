<?php

namespace App\Services;

use App\Models\FundSource;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-MST-05 & BR-07: Pengelolaan sumber dana (BOS, SPP, Komite, Donasi, dll.).
 */
class FundSourceService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, is_active?: bool}  $data
     */
    public function create(array $data, User $actor, ?string $ip = null): FundSource
    {
        return DB::transaction(function () use ($data, $actor, $ip): FundSource {
            $fundSource = FundSource::query()->create([
                'name' => $data['name'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $fundSource,
                action: 'fund_source.created',
                newValues: $fundSource->only(['name', 'is_active']),
                ip: $ip,
            );

            return $fundSource;
        });
    }

    /**
     * @param  array{name: string, is_active: bool}  $data
     */
    public function update(FundSource $fundSource, array $data, User $actor, ?string $ip = null): FundSource
    {
        return DB::transaction(function () use ($fundSource, $data, $actor, $ip): FundSource {
            $oldValues = $fundSource->only(['name', 'is_active']);

            $fundSource->update([
                'name' => $data['name'],
                'is_active' => (bool) $data['is_active'],
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $fundSource,
                action: 'fund_source.updated',
                oldValues: $oldValues,
                newValues: $fundSource->only(['name', 'is_active']),
                ip: $ip,
            );

            return $fundSource;
        });
    }

    public function toggleActive(FundSource $fundSource, User $actor, ?string $ip = null): FundSource
    {
        return DB::transaction(function () use ($fundSource, $actor, $ip): FundSource {
            $oldActive = $fundSource->is_active;
            $newActive = ! $oldActive;

            $fundSource->update(['is_active' => $newActive]);

            $this->auditService->record(
                actor: $actor,
                entity: $fundSource,
                action: 'fund_source.updated',
                oldValues: ['is_active' => $oldActive],
                newValues: ['is_active' => $newActive],
                ip: $ip,
            );

            return $fundSource;
        });
    }

    public function delete(FundSource $fundSource, User $actor, ?string $ip = null): void
    {
        // BR-07: Sumber dana terpakai tidak boleh dihapus.
        if ($fundSource->isUsed()) {
            throw ValidationException::withMessages([
                'fund_source' => 'Sumber dana yang sudah dipakai tidak dapat dihapus. Silakan nonaktifkan saja.',
            ]);
        }

        $this->auditService->record(
            actor: $actor,
            entity: $fundSource,
            action: 'fund_source.deleted',
            oldValues: $fundSource->only(['name']),
            ip: $ip,
        );

        $fundSource->delete();
    }
}
