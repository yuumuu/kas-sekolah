<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\CategoryType;
use App\Enums\TransactionSource;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * FR-TRX-08 (Fase 2): Layanan pencatatan transfer antar akun kas sebagai pasangan transaksi keluar-masuk.
 */
class TransferService
{
    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly AttachmentService $attachmentService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Evaluasi risiko saldo Kas Tunai menjadi negatif pada akun asal transfer (BR-06).
     *
     * @param  array{
     *     trx_date?: string|null,
     *     from_account_id?: int|string|null,
     *     amount?: int|string|null
     * }  $payload
     * @return array{
     *     cash_negative: array{is_negative: bool, policy: string, projected_balance: int, min_balance: int, message: string|null}
     * }
     */
    public function checkWarnings(array $payload): array
    {
        $setting = AppSetting::query()->first();
        $policy = $setting?->cash_negative_policy ?? CashNegativePolicy::Warn;

        $cashNegative = [
            'is_negative' => false,
            'policy' => $policy->value,
            'projected_balance' => 0,
            'min_balance' => 0,
            'message' => null,
        ];

        $fromAccountId = isset($payload['from_account_id']) ? (int) $payload['from_account_id'] : 0;
        $trxDate = isset($payload['trx_date']) ? trim((string) $payload['trx_date']) : '';
        $amount = isset($payload['amount']) ? (int) $payload['amount'] : 0;

        if ($fromAccountId > 0 && $trxDate !== '' && $amount > 0) {
            $fromAccount = Account::query()->find($fromAccountId);
            if ($fromAccount !== null && $fromAccount->type === AccountType::Cash) {
                $risk = $this->ledgerService->evaluateCashNegativeRisk($fromAccount, null, [
                    'trx_date' => $trxDate,
                    'type' => TransactionType::Out,
                    'amount' => $amount,
                ]);

                $cashNegative['projected_balance'] = $risk['projected_balance'];
                $cashNegative['min_balance'] = $risk['min_balance'];

                if ($risk['is_negative']) {
                    $formattedMin = 'Rp'.number_format($risk['min_balance'], 0, ',', '.');
                    $cashNegative['is_negative'] = true;
                    $cashNegative['message'] = $policy === CashNegativePolicy::Block
                        ? "Transfer diblokir karena saldo akun \"{$fromAccount->name}\" akan menjadi negatif ({$formattedMin}) sesuai kebijakan pengaturan (BR-06)."
                        : "Saldo akun \"{$fromAccount->name}\" akan menjadi negatif ({$formattedMin}). Pastikan nominal sudah benar sebelum melanjutkan (BR-06).";
                }
            }
        }

        return [
            'cash_negative' => $cashNegative,
        ];
    }

    /**
     * Buat pasangan transaksi transfer (keluar dari akun asal & masuk ke akun tujuan) secara atomik.
     *
     * @param  array{
     *     trx_date: string,
     *     from_account_id: int,
     *     to_account_id: int,
     *     fund_source_id: int,
     *     amount: int,
     *     description?: string|null,
     *     reference_no?: string|null,
     *     confirm_negative_cash?: bool
     * }  $data
     * @param  array<int, UploadedFile>  $files
     * @return array{out: Transaction, in: Transaction, transfer_group_id: string}
     */
    public function create(array $data, array $files, User $actor, ?string $ip = null): array
    {
        $setting = AppSetting::query()->firstOrFail();

        foreach ($files as $file) {
            $this->attachmentService->validateFile($file, $setting);
        }

        $fromAccountId = (int) $data['from_account_id'];
        $toAccountId = (int) $data['to_account_id'];

        if ($fromAccountId === $toAccountId) {
            throw ValidationException::withMessages([
                'to_account_id' => 'Akun tujuan tidak boleh sama dengan akun asal transfer.',
            ]);
        }

        return DB::transaction(function () use ($data, $files, $setting, $actor, $ip, $fromAccountId, $toAccountId): array {
            $ids = [$fromAccountId, $toAccountId];
            sort($ids);

            // Lock kedua akun berurutan berdasarkan ID untuk mencegah deadlock (NFR-08).
            $lockedAccounts = Account::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromAccount = $lockedAccounts->get($fromAccountId);
            $toAccount = $lockedAccounts->get($toAccountId);

            if ($fromAccount === null || ! $fromAccount->is_active) {
                throw ValidationException::withMessages([
                    'from_account_id' => 'Akun asal tidak ditemukan atau sedang nonaktif.',
                ]);
            }

            if ($toAccount === null || ! $toAccount->is_active) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Akun tujuan tidak ditemukan atau sedang nonaktif.',
                ]);
            }

            $fundSource = FundSource::query()->findOrFail((int) $data['fund_source_id']);
            if (! $fundSource->is_active) {
                throw ValidationException::withMessages([
                    'fund_source_id' => 'Sumber dana yang dipilih sedang nonaktif.',
                ]);
            }

            $amount = (int) $data['amount'];
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal transfer harus bilangan bulat Rupiah lebih dari 0 (BR-01).',
                ]);
            }

            $trxDate = (string) $data['trx_date'];
            $period = substr($trxDate, 0, 7);
            if ($this->ledgerService->isPeriodClosed($period)) {
                throw ValidationException::withMessages([
                    'trx_date' => "Periode {$period} sudah ditutup. Buka kembali periode terlebih dahulu untuk mencatat transfer (BR-04).",
                ]);
            }

            $this->assertTransactionDateAllowed($trxDate, $fromAccount, 'from_account_id', $setting);
            $this->assertTransactionDateAllowed($trxDate, $toAccount, 'to_account_id', $setting);

            $confirmed = (bool) ($data['confirm_negative_cash'] ?? false);
            $this->assertCashNegativePolicy($fromAccount, $setting, $trxDate, $amount, $confirmed);

            $outCategory = Category::query()->firstOrCreate(
                ['name' => 'Transfer Keluar', 'type' => CategoryType::Out],
                ['parent_id' => null, 'is_active' => true],
            );

            $inCategory = Category::query()->firstOrCreate(
                ['name' => 'Transfer Masuk', 'type' => CategoryType::In],
                ['parent_id' => null, 'is_active' => true],
            );

            $rawDescription = isset($data['description']) ? trim((string) $data['description']) : '';
            $outDescription = $rawDescription !== '' ? $rawDescription : "Transfer ke {$toAccount->name}";
            $inDescription = $rawDescription !== '' ? $rawDescription : "Transfer dari {$fromAccount->name}";
            $referenceNo = $this->nullableTrim($data['reference_no'] ?? null);

            $groupId = (string) Str::uuid();

            $outTrx = Transaction::query()->create([
                'account_id' => $fromAccount->id,
                'category_id' => $outCategory->id,
                'fund_source_id' => $fundSource->id,
                'type' => TransactionType::Out,
                'trx_date' => $trxDate,
                'amount' => $amount,
                'description' => $outDescription,
                'counterparty' => $toAccount->name,
                'reference_no' => $referenceNo,
                'status' => TransactionStatus::Posted,
                'source' => TransactionSource::Transfer,
                'transfer_group_id' => $groupId,
                'transfer_pair_id' => null,
                'created_by' => $actor->id,
            ]);

            $inTrx = Transaction::query()->create([
                'account_id' => $toAccount->id,
                'category_id' => $inCategory->id,
                'fund_source_id' => $fundSource->id,
                'type' => TransactionType::In,
                'trx_date' => $trxDate,
                'amount' => $amount,
                'description' => $inDescription,
                'counterparty' => $fromAccount->name,
                'reference_no' => $referenceNo,
                'status' => TransactionStatus::Posted,
                'source' => TransactionSource::Transfer,
                'transfer_group_id' => $groupId,
                'transfer_pair_id' => $outTrx->id,
                'created_by' => $actor->id,
            ]);

            $outTrx->update(['transfer_pair_id' => $inTrx->id]);

            if ($files !== []) {
                $this->attachmentService->storeForTransaction($outTrx, $files, $actor, $ip, 0);
            }

            $this->auditService->record(
                actor: $actor,
                entity: $outTrx,
                action: 'transaction.transfer_created',
                newValues: $this->snapshot($outTrx),
                ip: $ip,
            );

            $this->auditService->record(
                actor: $actor,
                entity: $inTrx,
                action: 'transaction.transfer_created',
                newValues: $this->snapshot($inTrx),
                ip: $ip,
            );

            return [
                'out' => $outTrx->fresh(),
                'in' => $inTrx->fresh(),
                'transfer_group_id' => $groupId,
            ];
        });
    }

    private function assertTransactionDateAllowed(
        string $trxDate,
        Account $account,
        string $labelKey,
        AppSetting $setting,
    ): void {
        $openingDate = $account->opening_date->format('Y-m-d');
        if ($trxDate < $openingDate) {
            throw ValidationException::withMessages([
                'trx_date' => "Tanggal transfer tidak boleh sebelum tanggal saldo awal akun \"{$account->name}\" ({$openingDate}) (BR-08).",
            ]);
        }

        if (! $setting->allow_future_transaction_date) {
            $today = CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d');
            if ($trxDate > $today) {
                throw ValidationException::withMessages([
                    'trx_date' => 'Tanggal transfer tidak boleh di masa depan sesuai pengaturan saat ini (BR-08).',
                ]);
            }
        }
    }

    private function assertCashNegativePolicy(
        Account $fromAccount,
        AppSetting $setting,
        string $trxDate,
        int $amount,
        bool $confirmed,
    ): void {
        if ($fromAccount->type !== AccountType::Cash) {
            return;
        }

        $risk = $this->ledgerService->evaluateCashNegativeRisk($fromAccount, null, [
            'trx_date' => $trxDate,
            'type' => TransactionType::Out,
            'amount' => $amount,
        ]);

        if (! $risk['is_negative']) {
            return;
        }

        $formattedMin = 'Rp'.number_format($risk['min_balance'], 0, ',', '.');

        if ($setting->cash_negative_policy === CashNegativePolicy::Block) {
            throw ValidationException::withMessages([
                'amount' => "Saldo akun \"{$fromAccount->name}\" tidak boleh negatif ({$formattedMin}) berdasarkan kebijakan blokir di pengaturan (BR-06).",
            ]);
        }

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirm_negative_cash' => "Saldo akun \"{$fromAccount->name}\" akan menjadi negatif ({$formattedMin}). Centang konfirmasi untuk tetap melanjutkan (BR-06).",
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Transaction $transaction): array
    {
        return [
            'account_id' => $transaction->account_id,
            'category_id' => $transaction->category_id,
            'fund_source_id' => $transaction->fund_source_id,
            'type' => $transaction->type->value,
            'trx_date' => $transaction->trx_date->format('Y-m-d'),
            'amount' => $transaction->amount,
            'description' => $transaction->description,
            'counterparty' => $transaction->counterparty,
            'reference_no' => $transaction->reference_no,
            'status' => $transaction->status->value,
            'source' => $transaction->source->value,
            'transfer_group_id' => $transaction->transfer_group_id,
            'transfer_pair_id' => $transaction->transfer_pair_id,
        ];
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
