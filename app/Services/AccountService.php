<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-MST-01 & BR-12: Layanan pengelolaan akun kas/rekening sekolah.
 */
class AccountService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, type: string, opening_balance: int, opening_date: string, is_active?: bool}  $data
     */
    public function create(array $data, User $actor, ?string $ip = null): Account
    {
        return DB::transaction(function () use ($data, $actor, $ip): Account {
            $account = Account::query()->create([
                'name' => $data['name'],
                'type' => AccountType::from($data['type']),
                'opening_balance' => (int) $data['opening_balance'],
                'opening_date' => $data['opening_date'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $account,
                action: 'account.created',
                newValues: $account->only(['name', 'type', 'opening_balance', 'opening_date', 'is_active']),
                ip: $ip,
            );

            return $account;
        });
    }

    /**
     * @param  array{name: string, type: string, opening_balance: int, opening_date: string, is_active: bool}  $data
     */
    public function update(Account $account, array $data, User $actor, ?string $ip = null): Account
    {
        return DB::transaction(function () use ($account, $data, $actor, $ip): Account {
            $lockedAccount = Account::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();

            $newOpeningBalance = (int) $data['opening_balance'];
            $newOpeningDate = $data['opening_date'];
            $currentOpeningDate = $lockedAccount->opening_date->format('Y-m-d');

            $openingChanged = $newOpeningBalance !== $lockedAccount->opening_balance
                || $newOpeningDate !== $currentOpeningDate;

            // BR-12: Saldo awal & tanggal saldo awal dikunci setelah ada transaksi apa pun (termasuk void).
            if ($openingChanged && $lockedAccount->isOpeningLocked()) {
                $messages = [];
                if ($newOpeningBalance !== $lockedAccount->opening_balance) {
                    $messages['opening_balance'] = 'Saldo awal akun sudah terkunci karena terdapat transaksi pada akun ini. Gunakan transaksi koreksi bila diperlukan.';
                }
                if ($newOpeningDate !== $currentOpeningDate) {
                    $messages['opening_date'] = 'Tanggal saldo awal akun sudah terkunci karena terdapat transaksi pada akun ini.';
                }

                throw ValidationException::withMessages($messages);
            }

            $oldValues = [
                'name' => $lockedAccount->name,
                'type' => $lockedAccount->type->value,
                'opening_balance' => $lockedAccount->opening_balance,
                'opening_date' => $currentOpeningDate,
                'is_active' => $lockedAccount->is_active,
            ];

            $lockedAccount->update([
                'name' => $data['name'],
                'type' => AccountType::from($data['type']),
                'opening_balance' => $newOpeningBalance,
                'opening_date' => $newOpeningDate,
                'is_active' => (bool) $data['is_active'],
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $lockedAccount,
                action: 'account.updated',
                oldValues: $oldValues,
                newValues: [
                    'name' => $lockedAccount->name,
                    'type' => $lockedAccount->type->value,
                    'opening_balance' => $lockedAccount->opening_balance,
                    'opening_date' => $lockedAccount->opening_date->format('Y-m-d'),
                    'is_active' => $lockedAccount->is_active,
                ],
                ip: $ip,
            );

            return $lockedAccount;
        });
    }

    public function toggleActive(Account $account, User $actor, ?string $ip = null): Account
    {
        return DB::transaction(function () use ($account, $actor, $ip): Account {
            $lockedAccount = Account::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();
            $oldActive = $lockedAccount->is_active;
            $newActive = ! $oldActive;

            $lockedAccount->update(['is_active' => $newActive]);

            $this->auditService->record(
                actor: $actor,
                entity: $lockedAccount,
                action: 'account.updated',
                oldValues: ['is_active' => $oldActive],
                newValues: ['is_active' => $newActive],
                ip: $ip,
            );

            return $lockedAccount;
        });
    }

    public function delete(Account $account, User $actor, ?string $ip = null): void
    {
        if ($account->isOpeningLocked()) {
            throw ValidationException::withMessages([
                'account' => 'Akun yang sudah memiliki transaksi tidak dapat dihapus. Silakan nonaktifkan saja.',
            ]);
        }

        $oldValues = [
            'name' => $account->name,
            'type' => $account->type->value,
            'opening_balance' => $account->opening_balance,
            'opening_date' => $account->opening_date->format('Y-m-d'),
        ];

        $this->auditService->record(
            actor: $actor,
            entity: $account,
            action: 'account.deleted',
            oldValues: $oldValues,
            ip: $ip,
        );

        $account->delete();
    }
}
