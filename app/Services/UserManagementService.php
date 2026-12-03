<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * FR-AUTH-04: Pengelolaan akun bendahara cadangan & pembaca oleh bendahara.
 */
class UserManagementService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function create(array $data, User $actor, ?string $ip = null): User
    {
        return DB::transaction(function () use ($data, $actor, $ip): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => UserRole::from($data['role']),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $user,
                action: 'user.created',
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'is_active' => true,
                ],
                ip: $ip,
            );

            return $user;
        });
    }

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool, password?: string|null}  $data
     */
    public function update(User $target, array $data, User $actor, ?string $ip = null): User
    {
        return DB::transaction(function () use ($target, $data, $actor, $ip): User {
            $newRole = UserRole::from($data['role']);
            $newActive = (bool) $data['is_active'];

            // FR-AUTH-04: tidak boleh menonaktifkan diri sendiri
            if ($target->id === $actor->id && ! $newActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }

            $wasActiveBendahara = $target->isBendahara() && $target->is_active;
            $staysActiveBendahara = $newRole === UserRole::Bendahara && $newActive;

            // FR-AUTH-04: tidak boleh menonaktifkan atau menurunkan bendahara aktif terakhir
            if ($wasActiveBendahara && ! $staysActiveBendahara) {
                $otherActiveBendaharaCount = User::query()
                    ->where('role', UserRole::Bendahara->value)
                    ->where('is_active', true)
                    ->where('id', '!=', $target->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveBendaharaCount === 0) {
                    throw ValidationException::withMessages([
                        'role' => 'Tidak dapat menonaktifkan atau mengubah peran bendahara aktif terakhir.',
                    ]);
                }
            }

            $oldValues = [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role->value,
                'is_active' => $target->is_active,
            ];

            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $newRole,
                'is_active' => $newActive,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make($data['password']);
            }

            $target->update($payload);

            $this->auditService->record(
                actor: $actor,
                entity: $target,
                action: 'user.updated',
                oldValues: $oldValues,
                newValues: [
                    'name' => $target->name,
                    'email' => $target->email,
                    'role' => $target->role->value,
                    'is_active' => $target->is_active,
                ],
                ip: $ip,
            );

            return $target;
        });
    }

    public function toggleActive(User $target, User $actor, ?string $ip = null): User
    {
        return $this->update(
            target: $target,
            data: [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role->value,
                'is_active' => ! $target->is_active,
            ],
            actor: $actor,
            ip: $ip,
        );
    }
}
