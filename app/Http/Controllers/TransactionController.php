<?php

namespace App\Http\Controllers;

use App\Enums\TransactionSource;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Http\Requests\Transactions\VoidTransactionRequest;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Services\LedgerService;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-TRX-01..07, FR-TRX-09, FR-LED-06: Controller tipis untuk manajemen transaksi kas.
 */
class TransactionController extends Controller
{
    public function create(Request $request): Response
    {
        Gate::authorize('create', Transaction::class);

        $defaultType = $request->query('type') === 'in' ? 'in' : 'out';
        $today = CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d');

        return Inertia::render('transactions/Create', [
            'defaultType' => $defaultType,
            'defaultDate' => $today,
            'accounts' => $this->accountOptions(),
            'categories' => $this->categoryOptions(),
            'fundSources' => $this->fundSourceOptions(),
        ]);
    }

    public function store(StoreTransactionRequest $request, TransactionService $service): RedirectResponse
    {
        $files = $request->file('attachments', []);
        $fileList = is_array($files) ? $files : [];

        $transaction = $service->create(
            data: $request->validated(),
            files: $fileList,
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('transactions.show', ['transaction' => $transaction->id])
            ->with('success', 'Transaksi berhasil dicatat.');
    }

    public function show(Transaction $transaction, LedgerService $ledgerService): Response
    {
        Gate::authorize('view', $transaction);

        $transaction->load([
            'account:id,name,type',
            'category:id,name,type',
            'fundSource:id,name',
            'creator:id,name',
            'updater:id,name',
            'voider:id,name',
            'attachments',
            'transferPair:id,account_id,type,reference_no,status',
            'transferPair.account:id,name,type',
        ]);

        $auditLogs = AuditLog::query()
            ->with('user:id,name')
            ->where('entity_type', $transaction->getMorphClass())
            ->where('entity_id', $transaction->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->user?->name ?? 'Sistem',
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'created_at' => $log->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ]);

        $ocrBreakdown = null;
        if ($transaction->source === TransactionSource::Ocr) {
            $linkedScan = OcrScan::query()
                ->where('confirmed_transaction_id', $transaction->id)
                ->first(['id', 'receipt_type', 'result_json']);

            if ($linkedScan !== null && is_array($linkedScan->result_json)) {
                $items = is_array($linkedScan->result_json['items'] ?? null) ? $linkedScan->result_json['items'] : [];
                $subtotal = $linkedScan->result_json['subtotal'] ?? null;
                $discount = $linkedScan->result_json['discount'] ?? null;
                $tax = $linkedScan->result_json['tax'] ?? null;

                if ($items !== [] || $subtotal !== null || $discount !== null || $tax !== null) {
                    $ocrBreakdown = [
                        'items' => $items,
                        'subtotal' => $subtotal,
                        'discount' => $discount,
                        'tax' => $tax,
                        'receipt_type' => $linkedScan->receipt_type?->value,
                    ];
                }
            }
        }

        return Inertia::render('transactions/Show', [
            'transaction' => [
                'id' => $transaction->id,
                'type' => $transaction->type->value,
                'status' => $transaction->status->value,
                'source' => $transaction->source->value,
                'is_transfer' => $transaction->isTransfer(),
                'transfer_group_id' => $transaction->transfer_group_id,
                'transfer_pair_id' => $transaction->transfer_pair_id,
                'transfer_pair' => $transaction->transferPair ? [
                    'id' => $transaction->transferPair->id,
                    'type' => $transaction->transferPair->type->value,
                    'status' => $transaction->transferPair->status->value,
                    'reference_no' => $transaction->transferPair->reference_no,
                    'account_name' => $transaction->transferPair->account?->name,
                ] : null,
                'trx_date' => $transaction->trx_date->format('Y-m-d'),
                'amount' => $transaction->amount,
                'description' => $transaction->description,
                'counterparty' => $transaction->counterparty,
                'reference_no' => $transaction->reference_no,
                'void_reason' => $transaction->void_reason,
                'voided_at' => $transaction->voided_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
                'created_at' => $transaction->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
                'updated_at' => $transaction->updated_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
                'account' => $transaction->account ? [
                    'id' => $transaction->account->id,
                    'name' => $transaction->account->name,
                    'type' => $transaction->account->type->value,
                ] : null,
                'category' => $transaction->category ? [
                    'id' => $transaction->category->id,
                    'name' => $transaction->category->name,
                    'type' => $transaction->category->type->value,
                ] : null,
                'fund_source' => $transaction->fundSource ? [
                    'id' => $transaction->fundSource->id,
                    'name' => $transaction->fundSource->name,
                ] : null,
                'creator_name' => $transaction->creator?->name,
                'updater_name' => $transaction->updater?->name,
                'voider_name' => $transaction->voider?->name,
                'attachments' => $transaction->attachments->map(fn ($att) => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'mime' => $att->mime,
                    'size' => $att->size,
                    'sha256' => $att->sha256,
                    'url' => route('attachments.show', ['attachment' => $att->id]),
                    'download_url' => route('attachments.show', ['attachment' => $att->id, 'download' => 1]),
                ]),
            ],
            'isPeriodClosed' => $ledgerService->isPeriodClosed($transaction->period()),
            'auditLogs' => $auditLogs,
            'ocrBreakdown' => $ocrBreakdown,
        ]);
    }

    public function edit(Transaction $transaction, LedgerService $ledgerService): Response|RedirectResponse
    {
        Gate::authorize('update', $transaction);

        if ($transaction->isTransfer()) {
            return redirect()
                ->route('transactions.show', ['transaction' => $transaction->id])
                ->with('error', 'Transaksi transfer antar akun tidak dapat diubah satu sisi. Batalkan (void) transfer lalu buat transfer baru (FR-TRX-08).');
        }

        $transaction->load('attachments');

        return Inertia::render('transactions/Edit', [
            'transaction' => [
                'id' => $transaction->id,
                'type' => $transaction->type->value,
                'status' => $transaction->status->value,
                'trx_date' => $transaction->trx_date->format('Y-m-d'),
                'account_id' => $transaction->account_id,
                'category_id' => $transaction->category_id,
                'fund_source_id' => $transaction->fund_source_id,
                'amount' => $transaction->amount,
                'description' => $transaction->description,
                'counterparty' => $transaction->counterparty,
                'reference_no' => $transaction->reference_no,
                'attachments' => $transaction->attachments->map(fn ($att) => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'mime' => $att->mime,
                    'size' => $att->size,
                    'url' => route('attachments.show', ['attachment' => $att->id]),
                ]),
            ],
            'isPeriodClosed' => $ledgerService->isPeriodClosed($transaction->period()),
            'accounts' => $this->accountOptions($transaction->account_id),
            'categories' => $this->categoryOptions($transaction->category_id),
            'fundSources' => $this->fundSourceOptions($transaction->fund_source_id),
        ]);
    }

    public function update(
        UpdateTransactionRequest $request,
        Transaction $transaction,
        TransactionService $service,
    ): RedirectResponse {
        $files = $request->file('attachments', []);
        $fileList = is_array($files) ? $files : [];
        $removeIds = $request->validated('remove_attachment_ids', []);

        $service->update(
            transaction: $transaction,
            data: $request->validated(),
            newFiles: $fileList,
            removeAttachmentIds: is_array($removeIds) ? $removeIds : [],
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('transactions.show', ['transaction' => $transaction->id])
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function void(
        VoidTransactionRequest $request,
        Transaction $transaction,
        TransactionService $service,
    ): RedirectResponse {
        $service->void(
            transaction: $transaction,
            reason: (string) $request->validated('void_reason'),
            actor: $request->user(),
            ip: $request->ip(),
            confirmNegativeCash: (bool) $request->validated('confirm_negative_cash', false),
        );

        return redirect()
            ->route('transactions.show', ['transaction' => $transaction->id])
            ->with('success', 'Transaksi telah dibatalkan (void).');
    }

    public function checkWarnings(Request $request, TransactionService $service): JsonResponse
    {
        Gate::authorize('create', Transaction::class);

        $excludeId = $request->input('exclude_transaction_id');
        $excluding = is_numeric($excludeId) ? Transaction::query()->find((int) $excludeId) : null;

        $files = $request->file('attachments', []);
        $fileList = is_array($files) ? $files : [];

        $warnings = $service->checkWarnings(
            payload: $request->only(['type', 'trx_date', 'account_id', 'amount', 'counterparty']),
            files: $fileList,
            excluding: $excluding,
        );

        return response()->json($warnings);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function accountOptions(?int $includeId = null): array
    {
        return Account::query()
            ->where(function ($query) use ($includeId): void {
                $query->where('is_active', true);
                if ($includeId !== null) {
                    $query->orWhereKey($includeId);
                }
            })
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Account $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'opening_date' => $account->opening_date->format('Y-m-d'),
                'is_active' => $account->is_active,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function categoryOptions(?int $includeId = null): array
    {
        return Category::query()
            ->where(function ($query) use ($includeId): void {
                $query->where('is_active', true);
                if ($includeId !== null) {
                    $query->orWhereKey($includeId);
                }
            })
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
                'is_active' => $category->is_active,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fundSourceOptions(?int $includeId = null): array
    {
        return FundSource::query()
            ->where(function ($query) use ($includeId): void {
                $query->where('is_active', true);
                if ($includeId !== null) {
                    $query->orWhereKey($includeId);
                }
            })
            ->orderBy('name')
            ->get()
            ->map(fn (FundSource $source) => [
                'id' => $source->id,
                'name' => $source->name,
                'is_active' => $source->is_active,
            ])
            ->all();
    }
}
