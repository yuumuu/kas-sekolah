<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * FR-AUTH-04: Pengelolaan akun Admin Sistem, Bendahara & Pembaca.
 */
class UserManagementService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, role: string, position?: string|null}  $data
     */
    public function create(array $data, User $actor, ?string $ip = null): User
    {
        $role = UserRole::from($data['role']);
        $position = $this->normalizePosition($data['position'] ?? null);

        // Bendahara tidak diizinkan membuat akun Admin Sistem.
        if ($role === UserRole::Admin && ! $actor->isAdmin()) {
            throw new AuthorizationException('Hanya Admin Sistem yang dapat membuat akun Admin Sistem.');
        }

        return DB::transaction(function () use ($data, $role, $position, $actor, $ip): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $role,
                'position' => $position,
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
                    'position' => $user->position,
                    'is_active' => true,
                ],
                ip: $ip,
            );

            return $user;
        });
    }

    /**
     * @param  array{name: string, email: string, role: string, position?: string|null, is_active: bool, password?: string|null}  $data
     */
    public function update(User $target, array $data, User $actor, ?string $ip = null): User
    {
        $newRole = UserRole::from($data['role']);
        $newActive = (bool) $data['is_active'];
        $newPosition = array_key_exists('position', $data)
            ? $this->normalizePosition($data['position'])
            : $target->position;

        // Bendahara tidak boleh mengubah akun Admin atau menaikkan peran menjadi Admin.
        if (($target->isAdmin() || $newRole === UserRole::Admin) && ! $actor->isAdmin()) {
            throw new AuthorizationException('Hanya Admin Sistem yang dapat mengelola akun ber-peran Admin Sistem.');
        }

        return DB::transaction(function () use ($target, $data, $newRole, $newPosition, $newActive, $actor, $ip): User {
            // Tidak boleh menonaktifkan diri sendiri
            if ($target->id === $actor->id && ! $newActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }

            $wasActiveBendahara = $target->isBendahara() && $target->is_active;
            $staysActiveBendahara = $newRole === UserRole::Bendahara && $newActive;

            // Tidak boleh menonaktifkan atau menurunkan bendahara aktif terakhir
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

            $wasActiveAdmin = $target->isAdmin() && $target->is_active;
            $staysActiveAdmin = $newRole === UserRole::Admin && $newActive;

            // Tidak boleh menonaktifkan atau menurunkan Admin Sistem aktif terakhir
            if ($wasActiveAdmin && ! $staysActiveAdmin) {
                $otherActiveAdminCount = User::query()
                    ->where('role', UserRole::Admin->value)
                    ->where('is_active', true)
                    ->where('id', '!=', $target->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdminCount === 0) {
                    throw ValidationException::withMessages([
                        'role' => 'Tidak dapat menonaktifkan atau mengubah peran Admin Sistem aktif terakhir.',
                    ]);
                }
            }

            $oldValues = [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role->value,
                'position' => $target->position,
                'is_active' => $target->is_active,
            ];

            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $newRole,
                'position' => $newPosition,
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
                    'position' => $target->position,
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
                'position' => $target->position,
                'is_active' => ! $target->is_active,
            ],
            actor: $actor,
            ip: $ip,
        );
    }

    private function normalizePosition(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
