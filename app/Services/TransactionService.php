<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\TransactionSource;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-TRX-01..07, FR-TRX-09, BR-01..13, NFR-08: Layanan inti pencatatan transaksi kas.
 */
class TransactionService
{
    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly AttachmentService $attachmentService,
        private readonly AuditService $auditService,
        private readonly BudgetService $budgetService,
    ) {}

    /**
     * Cek peringatan non-blocking duplikat (FR-TRX-07) dan risiko saldo Kas Tunai negatif (BR-06, FR-TRX-09).
     *
     * @param  array{
     *     type?: string|null,
     *     trx_date?: string|null,
     *     account_id?: int|string|null,
     *     amount?: int|string|null,
     *     counterparty?: string|null
     * }  $payload
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $existingHashes
     * @return array{
     *     duplicates: array<int, array<string, mixed>>,
     *     cash_negative: array{is_negative: bool, policy: string, projected_balance: int, min_balance: int, message: string|null}
     * }
     */
    public function checkWarnings(array $payload, array $files = [], ?Transaction $excluding = null, array $existingHashes = []): array
    {
        $setting = AppSetting::query()->first();
        $policy = $setting?->cash_negative_policy ?? CashNegativePolicy::Warn;

        $duplicates = [];
        $seenDuplicateKeys = [];

        // 1. Deteksi duplikat berdasarkan SHA-256 berkas lampiran (unggah baru maupun foto draf OCR).
        $hashes = array_values(array_filter(array_map(
            fn (mixed $hash): string => is_string($hash) ? trim($hash) : '',
            $existingHashes,
        )));
        foreach ($files as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $hashes[] = $this->attachmentService->computeHash($file);
            }
        }

        if ($hashes !== []) {
            $matchedAttachments = Attachment::query()
                ->with(['transaction' => fn ($query) => $query->select(['id', 'trx_date', 'amount', 'counterparty', 'description', 'status'])])
                ->whereIn('sha256', array_values(array_unique($hashes)))
                ->whereNotNull('transaction_id')
                ->whereHas('transaction', function ($query) use ($excluding): void {
                    $query->where('status', TransactionStatus::Posted->value)
                        ->when($excluding !== null, fn ($q) => $q->whereKeyNot($excluding->id));
                })
                ->get();

            foreach ($matchedAttachments as $attachment) {
                $trx = $attachment->transaction;
                if ($trx === null) {
                    continue;
                }
                $key = "hash:{$trx->id}";
                if (isset($seenDuplicateKeys[$key])) {
                    continue;
                }
                $seenDuplicateKeys[$key] = true;
                $duplicates[] = [
                    'reason' => "Berkas lampiran identik (SHA-256) dengan transaksi #{$trx->id}.",
                    'match_type' => 'file_hash',
                    'transaction_id' => $trx->id,
                    'trx_date' => $trx->trx_date->format('Y-m-d'),
                    'amount' => $trx->amount,
                    'counterparty' => $trx->counterparty,
                    'description' => $trx->description,
                ];
            }
        }

        // 2. Deteksi duplikat berdasarkan kombinasi tanggal, nominal, dan penerima/toko.
        $trxDate = isset($payload['trx_date']) ? trim((string) $payload['trx_date']) : '';
        $amount = isset($payload['amount']) ? (int) $payload['amount'] : 0;
        $counterparty = isset($payload['counterparty']) ? mb_strtolower(trim((string) $payload['counterparty'])) : '';

        if ($trxDate !== '' && $amount > 0 && $counterparty !== '') {
            $matchedTransactions = Transaction::query()
                ->where('status', TransactionStatus::Posted->value)
                ->whereDate('trx_date', $trxDate)
                ->where('amount', $amount)
                ->whereRaw('LOWER(TRIM(COALESCE(counterparty, \'\'))) = ?', [$counterparty])
                ->when($excluding !== null, fn ($query) => $query->whereKeyNot($excluding->id))
                ->limit(5)
                ->get(['id', 'trx_date', 'amount', 'counterparty', 'description']);

            foreach ($matchedTransactions as $trx) {
                $key = "combo:{$trx->id}";
                if (isset($seenDuplicateKeys[$key])) {
                    continue;
                }
                $seenDuplicateKeys[$key] = true;
                $duplicates[] = [
                    'reason' => "Tanggal, nominal, dan penerima sama dengan transaksi #{$trx->id}.",
                    'match_type' => 'date_amount_counterparty',
                    'transaction_id' => $trx->id,
                    'trx_date' => $trx->trx_date->format('Y-m-d'),
                    'amount' => $trx->amount,
                    'counterparty' => $trx->counterparty,
                    'description' => $trx->description,
                ];
            }
        }

        // 3. Evaluasi risiko saldo Kas Tunai menjadi negatif (BR-06).
        $cashNegative = [
            'is_negative' => false,
            'policy' => $policy->value,
            'projected_balance' => 0,
            'min_balance' => 0,
            'message' => null,
        ];

        $accountId = isset($payload['account_id']) ? (int) $payload['account_id'] : 0;
        $typeValue = isset($payload['type']) ? (string) $payload['type'] : '';
        $type = TransactionType::tryFrom($typeValue);

        if ($accountId > 0 && $trxDate !== '' && $amount > 0 && $type !== null) {
            $account = Account::query()->find($accountId);
            if ($account !== null && $account->type === AccountType::Cash) {
                $risk = $this->ledgerService->evaluateCashNegativeRisk($account, $excluding, [
                    'trx_date' => $trxDate,
                    'type' => $type,
                    'amount' => $amount,
                ]);

                if ($risk['is_negative']) {
                    $formattedMin = 'Rp'.number_format($risk['min_balance'], 0, ',', '.');
                    $message = $policy === CashNegativePolicy::Block
                        ? "Transaksi diblokir karena saldo akun \"{$account->name}\" akan menjadi negatif ({$formattedMin}) sesuai kebijakan pengaturan."
                        : "Saldo akun \"{$account->name}\" akan menjadi negatif ({$formattedMin}). Pastikan nominal sudah benar sebelum melanjutkan.";

                    $cashNegative = [
                        'is_negative' => true,
                        'policy' => $policy->value,
                        'projected_balance' => $risk['projected_balance'],
                        'min_balance' => $risk['min_balance'],
                        'message' => $message,
                    ];
                } else {
                    $cashNegative['projected_balance'] = $risk['projected_balance'];
                    $cashNegative['min_balance'] = $risk['min_balance'];
                }
            }
        }

        return [
            'duplicates' => $duplicates,
            'cash_negative' => $cashNegative,
        ];
    }

    /**
     * @param  array{
     *     type: string,
     *     trx_date: string,
     *     account_id: int,
     *     category_id: int,
     *     fund_source_id: int,
     *     amount: int,
     *     description: string,
     *     counterparty?: string|null,
     *     reference_no?: string|null,
     *     confirm_negative_cash?: bool
     * }  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function create(array $data, array $files, User $actor, ?string $ip = null): Transaction
    {
        $setting = AppSetting::query()->firstOrFail();

        // Validasi berkas sejak awal sebelum membuka mutasi DB.
        foreach ($files as $file) {
            $this->attachmentService->validateFile($file, $setting);
        }

        $transaction = DB::transaction(function () use ($data, $files, $setting, $actor, $ip): Transaction {
            $account = Account::query()->whereKey((int) $data['account_id'])->lockForUpdate()->firstOrFail();
            $category = Category::query()->findOrFail((int) $data['category_id']);
            $fundSource = FundSource::query()->findOrFail((int) $data['fund_source_id']);

            $type = TransactionType::from($data['type']);
            $amount = (int) $data['amount'];
            $trxDate = (string) $data['trx_date'];

            $this->assertMasterEntitiesValid($account, $category, $fundSource, $type);
            $this->assertAmountPositive($amount);
            $this->assertPeriodOpen(substr($trxDate, 0, 7), 'trx_date');
            $this->assertTransactionDateAllowed($trxDate, $account, $setting);

            // BR-13: Bukti wajib untuk pengeluaran >= ambang pengaturan (0 menonaktifkan).
            $threshold = (int) $setting->receipt_required_threshold;
            if ($type === TransactionType::Out && $threshold > 0 && $amount >= $threshold && count($files) === 0) {
                $formattedThreshold = 'Rp'.number_format($threshold, 0, ',', '.');
                throw ValidationException::withMessages([
                    'attachments' => "Bukti transaksi wajib dilampirkan untuk pengeluaran sebesar atau di atas {$formattedThreshold}.",
                ]);
            }

            // BR-06: Kebijakan saldo Kas Tunai negatif.
            $this->assertCashNegativePolicy(
                account: $account,
                setting: $setting,
                excluding: null,
                candidate: ['trx_date' => $trxDate, 'type' => $type, 'amount' => $amount],
                confirmed: (bool) ($data['confirm_negative_cash'] ?? false),
            );

            $referenceNo = $this->nullableTrim($data['reference_no'] ?? null);
            if ($referenceNo === null && ($setting->auto_reference_no ?? true)) {
                $prefix = $type === TransactionType::In ? 'BKM' : 'BKK';
                $referenceNo = self::generateReferenceNo($prefix, $trxDate);
            }

            $transaction = Transaction::query()->create([
                'account_id' => $account->id,
                'category_id' => $category->id,
                'fund_source_id' => $fundSource->id,
                'type' => $type,
                'trx_date' => $trxDate,
                'amount' => $amount,
                'description' => trim($data['description']),
                'counterparty' => $this->nullableTrim($data['counterparty'] ?? null),
                'reference_no' => $referenceNo,
                'status' => TransactionStatus::Posted,
                'source' => TransactionSource::Manual,
                'created_by' => $actor->id,
            ]);

            $this->attachmentService->storeForTransaction($transaction, $files, $actor, $ip, 0);

            $this->auditService->record(
                actor: $actor,
                entity: $transaction,
                action: 'transaction.created',
                newValues: $this->snapshot($transaction),
                ip: $ip,
            );

            return $transaction;
        });

        $this->budgetService->evaluateThresholdAlertsForTransaction($transaction);

        return $transaction;
    }

    /**
     * FR-OCR-09: Buat transaksi pengeluaran dari hasil verifikasi draf scan OCR dan tautkan seluruh foto scan.
     *
     * @param  array{
     *     trx_date: string,
     *     account_id: int,
     *     category_id: int,
     *     fund_source_id: int,
     *     amount: int,
     *     description: string,
     *     counterparty?: string|null,
     *     reference_no?: string|null,
     *     confirm_negative_cash?: bool
     * }  $data
     */
    public function createFromOcrScan(OcrScan $scan, array $data, User $actor, ?string $ip = null): Transaction
    {
        $setting = AppSetting::query()->firstOrFail();

        $transaction = DB::transaction(function () use ($scan, $data, $setting, $actor, $ip): Transaction {
            $account = Account::query()->whereKey((int) $data['account_id'])->lockForUpdate()->firstOrFail();
            $category = Category::query()->findOrFail((int) $data['category_id']);
            $fundSource = FundSource::query()->findOrFail((int) $data['fund_source_id']);

            $type = TransactionType::Out;
            $amount = (int) $data['amount'];
            $trxDate = (string) $data['trx_date'];

            $this->assertMasterEntitiesValid($account, $category, $fundSource, $type);
            $this->assertAmountPositive($amount);
            $this->assertPeriodOpen(substr($trxDate, 0, 7), 'trx_date');
            $this->assertTransactionDateAllowed($trxDate, $account, $setting);

            $attachmentCount = Attachment::query()
                ->where('ocr_scan_id', $scan->id)
                ->count();

            $threshold = (int) $setting->receipt_required_threshold;
            if ($threshold > 0 && $amount >= $threshold && $attachmentCount < 1) {
                $formattedThreshold = 'Rp'.number_format($threshold, 0, ',', '.');
                throw ValidationException::withMessages([
                    'attachments' => "Bukti transaksi wajib dilampirkan untuk pengeluaran sebesar atau di atas {$formattedThreshold}.",
                ]);
            }

            $this->assertCashNegativePolicy(
                account: $account,
                setting: $setting,
                excluding: null,
                candidate: ['trx_date' => $trxDate, 'type' => $type, 'amount' => $amount],
                confirmed: (bool) ($data['confirm_negative_cash'] ?? false),
            );

            $referenceNo = $this->nullableTrim($data['reference_no'] ?? null);
            if ($referenceNo === null && ($setting->auto_reference_no ?? true)) {
                $referenceNo = self::generateReferenceNo('BKK', $trxDate);
            }

            $transaction = Transaction::query()->create([
                'account_id' => $account->id,
                'category_id' => $category->id,
                'fund_source_id' => $fundSource->id,
                'type' => $type,
                'trx_date' => $trxDate,
                'amount' => $amount,
                'description' => trim($data['description']),
                'counterparty' => $this->nullableTrim($data['counterparty'] ?? null),
                'reference_no' => $referenceNo,
                'status' => TransactionStatus::Posted,
                'source' => TransactionSource::Ocr,
                'created_by' => $actor->id,
            ]);

            Attachment::query()
                ->where('ocr_scan_id', $scan->id)
                ->update(['transaction_id' => $transaction->id]);

            $this->auditService->record(
                actor: $actor,
                entity: $transaction,
                action: 'transaction.created',
                newValues: $this->snapshot($transaction),
                ip: $ip,
            );

            return $transaction;
        });

        $this->budgetService->evaluateThresholdAlertsForTransaction($transaction);

        return $transaction;
    }

    /**
     * @param  array{
     *     type: string,
     *     trx_date: string,
     *     account_id: int,
     *     category_id: int,
     *     fund_source_id: int,
     *     amount: int,
     *     description: string,
     *     counterparty?: string|null,
     *     reference_no?: string|null,
     *     confirm_negative_cash?: bool
     * }  $data
     * @param  array<int, UploadedFile>  $newFiles
     * @param  array<int, int>  $removeAttachmentIds
     */
    public function update(
        Transaction $transaction,
        array $data,
        array $newFiles,
        array $removeAttachmentIds,
        User $actor,
        ?string $ip = null,
    ): Transaction {
        $setting = AppSetting::query()->firstOrFail();

        foreach ($newFiles as $file) {
            $this->attachmentService->validateFile($file, $setting);
        }

        $updated = DB::transaction(function () use ($transaction, $data, $newFiles, $removeAttachmentIds, $setting, $actor, $ip): Transaction {
            $newAccountId = (int) $data['account_id'];
            $accountIdsToLock = array_values(array_unique([$transaction->account_id, $newAccountId]));
            sort($accountIdsToLock);

            // Lock akun berurutan berdasarkan ID untuk menghindari deadlock (NFR-08).
            $lockedAccounts = Account::query()
                ->whereIn('id', $accountIdsToLock)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lockedTransaction = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($lockedTransaction->isVoid()) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi yang sudah dibatalkan tidak dapat diubah.',
                ]);
            }

            if ($lockedTransaction->isTransfer()) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi transfer antar akun tidak dapat diubah satu sisi. Batalkan transfer lalu buat transfer baru.',
                ]);
            }

            $oldPeriod = $lockedTransaction->period();
            $newTrxDate = (string) $data['trx_date'];
            $newPeriod = substr($newTrxDate, 0, 7);

            // FR-TRX-03 & BR-04: Periode lama dan periode baru harus terbuka.
            $this->assertPeriodOpen($oldPeriod, 'trx_date', 'Periode asal transaksi sudah ditutup sehingga tidak dapat diubah.');
            $this->assertPeriodOpen($newPeriod, 'trx_date', 'Periode tujuan sudah ditutup sehingga transaksi tidak dapat dipindahkan ke periode tersebut.');

            $oldAccount = $lockedAccounts->get($lockedTransaction->account_id);
            $newAccount = $lockedAccounts->get($newAccountId);
            if ($oldAccount === null || $newAccount === null) {
                throw ValidationException::withMessages([
                    'account_id' => 'Akun kas yang dipilih tidak ditemukan.',
                ]);
            }

            $category = Category::query()->findOrFail((int) $data['category_id']);
            $fundSource = FundSource::query()->findOrFail((int) $data['fund_source_id']);
            $newType = TransactionType::from($data['type']);
            $newAmount = (int) $data['amount'];

            $this->assertMasterEntitiesValid(
                account: $newAccount,
                category: $category,
                fundSource: $fundSource,
                type: $newType,
                existing: $lockedTransaction,
            );
            $this->assertAmountPositive($newAmount);
            $this->assertTransactionDateAllowed($newTrxDate, $newAccount, $setting);

            $existingAttachments = Attachment::query()
                ->where('transaction_id', $lockedTransaction->id)
                ->orderBy('sort_order')
                ->get();

            $validRemoveIds = array_values(array_unique(array_map('intval', $removeAttachmentIds)));
            $attachmentsToRemove = $existingAttachments->whereIn('id', $validRemoveIds);
            $remainingCount = $existingAttachments->count() - $attachmentsToRemove->count() + count($newFiles);

            $threshold = (int) $setting->receipt_required_threshold;
            if ($newType === TransactionType::Out && $threshold > 0 && $newAmount >= $threshold && $remainingCount < 1) {
                $formattedThreshold = 'Rp'.number_format($threshold, 0, ',', '.');
                throw ValidationException::withMessages([
                    'attachments' => "Bukti transaksi wajib tersisa minimal 1 berkas untuk pengeluaran sebesar atau di atas {$formattedThreshold}.",
                ]);
            }

            $confirmed = (bool) ($data['confirm_negative_cash'] ?? false);

            // Jika transaksi dipindah keluar dari akun Kas Tunai, evaluasi risiko negatif akun lama juga.
            if ($oldAccount->id !== $newAccount->id && $oldAccount->type === AccountType::Cash) {
                $this->assertCashNegativePolicy(
                    account: $oldAccount,
                    setting: $setting,
                    excluding: $lockedTransaction,
                    candidate: null,
                    confirmed: $confirmed,
                );
            }

            $this->assertCashNegativePolicy(
                account: $newAccount,
                setting: $setting,
                excluding: $lockedTransaction,
                candidate: ['trx_date' => $newTrxDate, 'type' => $newType, 'amount' => $newAmount],
                confirmed: $confirmed,
            );

            $oldValues = $this->snapshot($lockedTransaction);

            $lockedTransaction->update([
                'account_id' => $newAccount->id,
                'category_id' => $category->id,
                'fund_source_id' => $fundSource->id,
                'type' => $newType,
                'trx_date' => $newTrxDate,
                'amount' => $newAmount,
                'description' => trim($data['description']),
                'counterparty' => $this->nullableTrim($data['counterparty'] ?? null),
                'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                'updated_by' => $actor->id,
            ]);

            foreach ($attachmentsToRemove as $attachment) {
                $this->attachmentService->delete($attachment, $actor, $ip, skipThresholdCheck: true);
            }

            $nextSort = (int) (Attachment::query()->where('transaction_id', $lockedTransaction->id)->max('sort_order') ?? -1) + 1;
            $this->attachmentService->storeForTransaction($lockedTransaction, $newFiles, $actor, $ip, $nextSort);

            $this->auditService->record(
                actor: $actor,
                entity: $lockedTransaction,
                action: 'transaction.updated',
                oldValues: $oldValues,
                newValues: $this->snapshot($lockedTransaction),
                ip: $ip,
            );

            return $lockedTransaction;
        });

        $this->budgetService->evaluateThresholdAlertsForTransaction($updated);

        return $updated;
    }

    public function void(
        Transaction $transaction,
        string $reason,
        User $actor,
        ?string $ip = null,
        bool $confirmNegativeCash = false,
    ): Transaction {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'void_reason' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        $setting = AppSetting::query()->firstOrFail();

        return DB::transaction(function () use ($transaction, $trimmedReason, $setting, $actor, $ip, $confirmNegativeCash): Transaction {
            if ($transaction->isTransfer()) {
                return $this->voidTransferGroup($transaction, $trimmedReason, $setting, $actor, $ip, $confirmNegativeCash);
            }

            $account = Account::query()->whereKey($transaction->account_id)->lockForUpdate()->firstOrFail();
            $lockedTransaction = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($lockedTransaction->isVoid()) {
                throw ValidationException::withMessages([
                    'void_reason' => 'Transaksi ini sudah dibatalkan (void) sebelumnya.',
                ]);
            }

            if ($lockedTransaction->isTransfer()) {
                return $this->voidTransferGroup($lockedTransaction, $trimmedReason, $setting, $actor, $ip, $confirmNegativeCash);
            }

            $this->assertPeriodOpen($lockedTransaction->period(), 'void_reason');

            if ($lockedTransaction->type === TransactionType::In && $account->type === AccountType::Cash) {
                $this->assertCashNegativePolicy(
                    account: $account,
                    setting: $setting,
                    excluding: $lockedTransaction,
                    candidate: null,
                    confirmed: $confirmNegativeCash,
                );
            }

            $oldValues = $this->snapshot($lockedTransaction);

            $lockedTransaction->update([
                'status' => TransactionStatus::Void,
                'void_reason' => $trimmedReason,
                'voided_at' => now(),
                'voided_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $lockedTransaction,
                action: 'transaction.voided',
                oldValues: $oldValues,
                newValues: $this->snapshot($lockedTransaction),
                ip: $ip,
            );

            return $lockedTransaction;
        });
    }

    private function voidTransferGroup(
        Transaction $transaction,
        string $trimmedReason,
        AppSetting $setting,
        User $actor,
        ?string $ip,
        bool $confirmNegativeCash,
    ): Transaction {
        $pairIds = $transaction->transfer_group_id !== null
            ? Transaction::query()
                ->where('transfer_group_id', $transaction->transfer_group_id)
                ->pluck('id')
                ->all()
            : array_values(array_unique(array_filter([$transaction->id, $transaction->transfer_pair_id])));

        if (! in_array($transaction->id, $pairIds, true)) {
            $pairIds[] = $transaction->id;
        }
        sort($pairIds);

        $accountIds = Transaction::query()
            ->whereIn('id', $pairIds)
            ->pluck('account_id')
            ->unique()
            ->sort()
            ->values()
            ->all();

        // Lock akun dan pasangan transaksi berurutan berdasarkan ID untuk menghindari deadlock (NFR-08).
        $lockedAccounts = Account::query()
            ->whereIn('id', $accountIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $lockedTransactions = Transaction::query()
            ->whereIn('id', $pairIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $primary = $lockedTransactions->get($transaction->id);
        if ($primary === null || $primary->isVoid()) {
            throw ValidationException::withMessages([
                'void_reason' => 'Transaksi transfer ini sudah dibatalkan (void) sebelumnya.',
            ]);
        }

        foreach ($lockedTransactions as $lockedTrx) {
            if ($lockedTrx->isVoid()) {
                continue;
            }
            $this->assertPeriodOpen($lockedTrx->period(), 'void_reason');

            $account = $lockedAccounts->get($lockedTrx->account_id);
            if ($account !== null && $lockedTrx->type === TransactionType::In && $account->type === AccountType::Cash) {
                $this->assertCashNegativePolicy(
                    account: $account,
                    setting: $setting,
                    excluding: $lockedTrx,
                    candidate: null,
                    confirmed: $confirmNegativeCash,
                );
            }
        }

        $voidedAt = now();
        foreach ($lockedTransactions as $lockedTrx) {
            if ($lockedTrx->isVoid()) {
                continue;
            }

            $oldValues = $this->snapshot($lockedTrx);

            $lockedTrx->update([
                'status' => TransactionStatus::Void,
                'void_reason' => $trimmedReason,
                'voided_at' => $voidedAt,
                'voided_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $lockedTrx,
                action: 'transaction.voided',
                oldValues: $oldValues,
                newValues: $this->snapshot($lockedTrx),
                ip: $ip,
            );
        }

        return $primary->fresh();
    }

    private function assertMasterEntitiesValid(
        Account $account,
        Category $category,
        FundSource $fundSource,
        TransactionType $type,
        ?Transaction $existing = null,
    ): void {
        $messages = [];

        if (! $account->is_active && $existing?->account_id !== $account->id) {
            $messages['account_id'] = 'Akun kas yang dipilih sedang nonaktif.';
        }

        if (! $category->is_active && $existing?->category_id !== $category->id) {
            $messages['category_id'] = 'Kategori yang dipilih sedang nonaktif.';
        }

        if ($category->type->value !== $type->value) {
            $messages['category_id'] = 'Kategori tidak sesuai dengan jenis transaksi (Kas Masuk / Kas Keluar).';
        }

        if (! $fundSource->is_active && $existing?->fund_source_id !== $fundSource->id) {
            $messages['fund_source_id'] = 'Sumber dana yang dipilih sedang nonaktif.';
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }
    }

    private function assertAmountPositive(int $amount): void
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus bilangan bulat Rupiah lebih dari 0.',
            ]);
        }
    }

    private function assertPeriodOpen(string $period, string $errorKey, ?string $customMessage = null): void
    {
        if ($this->ledgerService->isPeriodClosed($period)) {
            throw ValidationException::withMessages([
                $errorKey => $customMessage ?? "Periode {$period} sudah ditutup. Buka kembali periode terlebih dahulu untuk melakukan perubahan.",
            ]);
        }
    }

    private function assertTransactionDateAllowed(string $trxDate, Account $account, AppSetting $setting): void
    {
        $openingDate = $account->opening_date->format('Y-m-d');
        if ($trxDate < $openingDate) {
            throw ValidationException::withMessages([
                'trx_date' => "Tanggal transaksi tidak boleh sebelum tanggal saldo awal akun ({$openingDate}).",
            ]);
        }

        if (! $setting->allow_future_transaction_date) {
            $today = CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d');
            if ($trxDate > $today) {
                throw ValidationException::withMessages([
                    'trx_date' => 'Tanggal transaksi tidak boleh di masa depan sesuai pengaturan saat ini.',
                ]);
            }
        }
    }

    /**
     * @param  array{trx_date: string, type: TransactionType, amount: int}|null  $candidate
     */
    private function assertCashNegativePolicy(
        Account $account,
        AppSetting $setting,
        ?Transaction $excluding,
        ?array $candidate,
        bool $confirmed,
    ): void {
        if ($account->type !== AccountType::Cash) {
            return;
        }

        $risk = $this->ledgerService->evaluateCashNegativeRisk($account, $excluding, $candidate);
        if (! $risk['is_negative']) {
            return;
        }

        $formattedMin = 'Rp'.number_format($risk['min_balance'], 0, ',', '.');

        if ($setting->cash_negative_policy === CashNegativePolicy::Block) {
            throw ValidationException::withMessages([
                'amount' => "Saldo akun \"{$account->name}\" tidak boleh negatif ({$formattedMin}) berdasarkan kebijakan blokir di pengaturan.",
            ]);
        }

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirm_negative_cash' => "Saldo akun \"{$account->name}\" akan menjadi negatif ({$formattedMin}). Centang konfirmasi untuk tetap menyimpan.",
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
            'void_reason' => $transaction->void_reason,
        ];
    }

    public static function generateReferenceNo(string $prefix, string $trxDate): string
    {
        $ym = CarbonImmutable::createFromFormat('Y-m-d', substr($trxDate, 0, 10), 'Asia/Jakarta')->format('ym');
        $pattern = "{$prefix}-{$ym}-";

        $existing = Transaction::query()
            ->where('reference_no', 'like', $pattern.'%')
            ->pluck('reference_no');

        $maxSeq = 0;
        foreach ($existing as $ref) {
            if (is_string($ref) && preg_match('/^'.preg_quote($pattern, '/').'(\d+)$/', $ref, $m) === 1) {
                $seq = (int) $m[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = sprintf('%s%03d', $pattern, $nextSeq);
            $nextSeq++;
        } while (Transaction::query()->where('reference_no', $candidate)->exists());

        return $candidate;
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
