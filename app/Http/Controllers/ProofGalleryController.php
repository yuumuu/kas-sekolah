<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\Transaction;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Galeri Bukti Transaksi privat (BR-09): mendukung pratinjau tumpukan (stack) untuk transaksi multi-bukti.
 */
class ProofGalleryController extends Controller
{
    public function index(Request $request, LedgerService $ledgerService): Response
    {
        $rawPeriod = trim((string) $request->query('period', ''));
        $isAllPeriods = $rawPeriod === 'all';
        $period = $isAllPeriods ? 'all' : $ledgerService->resolvePeriod($rawPeriod !== '' ? $rawPeriod : null);

        $rawAccountId = $request->query('account_id');
        $accountId = is_numeric($rawAccountId) && (int) $rawAccountId > 0 ? (int) $rawAccountId : null;
        $type = in_array($request->query('type'), ['in', 'out'], true) ? (string) $request->query('type') : '';
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->whereHas('attachments');

        if (! $isAllPeriods) {
            $bounds = $ledgerService->getPeriodBounds($period);
            $baseQuery->whereBetween('trx_date', [$bounds['start'], $bounds['end']]);
        }

        if ($accountId !== null) {
            $baseQuery->where('account_id', $accountId);
        }

        if ($type !== '') {
            $baseQuery->where('type', $type);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $baseQuery->where(function ($q) use ($like): void {
                $q->where('description', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('counterparty', 'like', $like);
            });
        }

        $totalFilesCount = Attachment::query()
            ->whereIn('transaction_id', (clone $baseQuery)->select('id'))
            ->count();

        $imageFilesCount = Attachment::query()
            ->whereIn('transaction_id', (clone $baseQuery)->select('id'))
            ->where('mime', 'like', 'image/%')
            ->count();
        $pdfFilesCount = max(0, $totalFilesCount - $imageFilesCount);

        $inTransactionsCount = (clone $baseQuery)->where('type', 'in')->count();
        $outTransactionsCount = (clone $baseQuery)->where('type', 'out')->count();

        // Scope transaksi posted (dengan atau tanpa lampiran) untuk metrik kelengkapan bukti.
        $allPostedQuery = Transaction::query()
            ->where('status', TransactionStatus::Posted->value);

        if (! $isAllPeriods) {
            $bounds = $ledgerService->getPeriodBounds($period);
            $allPostedQuery->whereBetween('trx_date', [$bounds['start'], $bounds['end']]);
        }
        if ($accountId !== null) {
            $allPostedQuery->where('account_id', $accountId);
        }
        if ($type !== '') {
            $allPostedQuery->where('type', $type);
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $allPostedQuery->where(function ($q) use ($like): void {
                $q->where('description', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('counterparty', 'like', $like);
            });
        }

        $totalPostedTransactions = (clone $allPostedQuery)->count();
        $threshold = Schema::hasTable('app_settings')
            ? (int) (AppSetting::query()->value('receipt_required_threshold') ?? 100000)
            : 100000;
        $aboveThresholdTotal = $threshold > 0
            ? (clone $allPostedQuery)->where('amount', '>=', $threshold)->count()
            : 0;
        $aboveThresholdCovered = $threshold > 0
            ? (clone $allPostedQuery)->where('amount', '>=', $threshold)->whereHas('attachments')->count()
            : 0;

        $paginator = $baseQuery
            ->with([
                'attachments:id,transaction_id,original_name,mime,size,sort_order',
                'account:id,name,type',
                'category:id,name',
                'fundSource:id,name',
            ])
            ->orderByDesc('trx_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(function (Transaction $trx): array {
                return [
                    'id' => $trx->id,
                    'reference_no' => $trx->reference_no ?: "#{$trx->id}",
                    'trx_date' => $trx->trx_date->format('Y-m-d'),
                    'type' => $trx->type->value,
                    'amount' => $trx->amount,
                    'description' => $trx->description,
                    'counterparty' => $trx->counterparty,
                    'account_name' => $trx->account?->name,
                    'category_name' => $trx->category?->name,
                    'fund_source_name' => $trx->fundSource?->name,
                    'attachments_count' => $trx->attachments->count(),
                    'attachments' => $trx->attachments->map(fn (Attachment $att): array => [
                        'id' => $att->id,
                        'original_name' => $att->original_name,
                        'mime' => $att->mime,
                        'size' => $att->size,
                        'url' => route('attachments.show', ['attachment' => $att->id]),
                        'download_url' => route('attachments.show', ['attachment' => $att->id, 'download' => 1]),
                    ])->values()->all(),
                ];
            });

        $accounts = Account::query()
            ->orderByDesc('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'is_active'])
            ->map(fn (Account $a): array => [
                'id' => $a->id,
                'name' => $a->name,
                'type' => $a->type->value,
                'is_active' => $a->is_active,
            ]);

        $coveragePct = $totalPostedTransactions > 0
            ? round(($paginator->total() / $totalPostedTransactions) * 100, 1)
            : 0.0;

        return Inertia::render('gallery/Index', [
            'items' => $paginator,
            'accounts' => $accounts,
            'stats' => [
                'transactions_count' => $paginator->total(),
                'files_count' => $totalFilesCount,
                'image_files_count' => $imageFilesCount,
                'pdf_files_count' => $pdfFilesCount,
                'in_transactions_count' => $inTransactionsCount,
                'out_transactions_count' => $outTransactionsCount,
                'total_posted_transactions' => $totalPostedTransactions,
                'coverage_pct' => $coveragePct,
                'receipt_required_threshold' => $threshold,
                'above_threshold_total' => $aboveThresholdTotal,
                'above_threshold_covered' => $aboveThresholdCovered,
            ],
            'filters' => [
                'period' => $period,
                'default_period' => $ledgerService->resolvePeriod(null),
                'account_id' => $accountId,
                'type' => $type,
                'q' => $search,
            ],
        ]);
    }
}
