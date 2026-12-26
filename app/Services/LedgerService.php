<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\TransactionSource;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Sumber kebenaran tunggal perhitungan saldo & arus kas (FR-LED-01..05, BR-01..03, Lampiran B).
 * Seluruh nominal menggunakan integer Rupiah bulat (BIGINT).
 */
class LedgerService
{
    public function resolvePeriod(?string $period): string
    {
        if (is_string($period) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1) {
            return $period;
        }

        return CarbonImmutable::now('Asia/Jakarta')->format('Y-m');
    }

    /**
     * @return array{start: string, end: string}
     */
    public function getPeriodBounds(string $period): array
    {
        $resolved = $this->resolvePeriod($period);
        $start = CarbonImmutable::createFromFormat('Y-m-d', $resolved.'-01', 'Asia/Jakarta');

        return [
            'start' => $start->startOfMonth()->format('Y-m-d'),
            'end' => $start->endOfMonth()->format('Y-m-d'),
        ];
    }

    public function isPeriodClosed(string $period): bool
    {
        return AccountingPeriod::query()
            ->where('period', $this->resolvePeriod($period))
            ->where('status', 'closed')
            ->exists();
    }

    /**
     * FR-LED-01 & Lampiran B:
     * Saldo awal periode = jumlah saldo awal akun terpilih + jumlah bertanda semua transaksi aktif sebelum periode.
     */
    public function getOpeningBalanceForPeriod(string $period, ?int $accountId = null): int
    {
        $bounds = $this->getPeriodBounds($period);

        $accountsOpening = (int) Account::query()
            ->when($accountId !== null, fn ($query) => $query->whereKey($accountId))
            ->whereDate('opening_date', '<=', $bounds['end'])
            ->sum('opening_balance');

        // Hindari pengurangan langsung di kolom UNSIGNED BIGINT agar aman di MySQL 8 & MariaDB.
        // Transfer antar akun bersifat netral pada tampilan gabungan ($accountId === null).
        $prior = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->whereDate('trx_date', '<', $bounds['start'])
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
            ->when($accountId === null, fn ($query) => $query->where('source', '!=', TransactionSource::Transfer->value))
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) AS total_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) AS total_out")
            ->first();

        $priorNet = (int) ($prior->total_in ?? 0) - (int) ($prior->total_out ?? 0);

        return $accountsOpening + $priorNet;
    }

    /**
     * FR-LED-01..05, FR-LED-07 & Lampiran B:
     * Saldo berjalan selalu dihitung atas seluruh transaksi aktif urut (trx_date ASC, id ASC).
     * Pada tampilan gabungan ($accountId === null), transfer antar akun bersifat netral (tidak memengaruhi
     * total_in, total_out, maupun saldo berjalan) agar arus kas sekolah tidak terinflasi.
     * Penyaringan jenis & filter lanjutan (FR-LED-07) dilakukan SETELAH saldo berjalan dihitung.
     *
     * @param  array{
     *     q?: string|null,
     *     category_id?: int|null,
     *     fund_source_id?: int|null,
     *     status?: string|null,
     *     min_amount?: int|null,
     *     max_amount?: int|null,
     *     transfer?: string|null
     * }  $filters
     * @return array{
     *     period: string,
     *     account_id: int|null,
     *     is_period_closed: bool,
     *     has_active_filters: bool,
     *     opening_balance: int,
     *     total_in: int,
     *     total_out: int,
     *     closing_balance: int,
     *     posted_count: int,
     *     void_count: int,
     *     filtered_posted_total: int,
     *     filtered_posted_count: int,
     *     filtered_void_count: int,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function getLedger(
        string $period,
        ?int $accountId = null,
        ?TransactionType $filterType = null,
        array $filters = [],
    ): array {
        $resolvedPeriod = $this->resolvePeriod($period);
        $bounds = $this->getPeriodBounds($resolvedPeriod);
        $openingBalance = $this->getOpeningBalanceForPeriod($resolvedPeriod, $accountId);
        $isClosed = $this->isPeriodClosed($resolvedPeriod);

        $transactions = Transaction::query()
            ->with([
                'account:id,name,type',
                'category:id,name,type',
                'fundSource:id,name',
                'creator:id,name',
                'transferPair:id,account_id,type',
                'transferPair.account:id,name',
                'attachments:id,transaction_id,original_name,mime,size,sort_order',
            ])
            ->withCount('attachments')
            ->whereBetween('trx_date', [$bounds['start'], $bounds['end']])
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
            ->orderBy('trx_date')
            ->orderBy('id')
            ->get();

        $running = $openingBalance;
        $totalIn = 0;
        $totalOut = 0;
        $postedCount = 0;
        $voidCount = 0;
        $allRows = [];

        foreach ($transactions as $transaction) {
            $isPosted = $transaction->isPosted();
            $isTransfer = $transaction->isTransfer();
            $affectsTotals = $accountId !== null || ! $isTransfer;
            $rowRunning = null;

            if ($isPosted) {
                if ($affectsTotals) {
                    if ($transaction->type === TransactionType::In) {
                        $running += $transaction->amount;
                        $totalIn += $transaction->amount;
                    } else {
                        $running -= $transaction->amount;
                        $totalOut += $transaction->amount;
                    }
                }
                $postedCount++;
                $rowRunning = $running;
            } else {
                $voidCount++;
            }

            $allRows[] = [
                'id' => $transaction->id,
                'trx_date' => $transaction->trx_date->format('Y-m-d'),
                'type' => $transaction->type->value,
                'status' => $transaction->status->value,
                'source' => $transaction->source->value,
                'is_transfer' => $isTransfer,
                'transfer_group_id' => $transaction->transfer_group_id,
                'transfer_pair_id' => $transaction->transfer_pair_id,
                'transfer_pair_account_name' => $transaction->transferPair?->account?->name,
                'affects_totals' => $affectsTotals,
                'amount' => $transaction->amount,
                'description' => $transaction->description,
                'counterparty' => $transaction->counterparty,
                'reference_no' => $transaction->reference_no,
                'void_reason' => $transaction->void_reason,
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
                'attachments_count' => (int) $transaction->attachments_count,
                'attachments' => $transaction->attachments->map(fn ($att): array => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'mime' => $att->mime,
                    'size' => $att->size,
                    'url' => route('attachments.show', ['attachment' => $att->id]),
                    'download_url' => route('attachments.show', ['attachment' => $att->id, 'download' => 1]),
                ])->values()->all(),
                'running_balance' => $rowRunning,
            ];
        }

        $q = isset($filters['q']) ? mb_strtolower(trim((string) $filters['q'])) : '';
        $categoryId = isset($filters['category_id']) && is_numeric($filters['category_id']) && (int) $filters['category_id'] > 0
            ? (int) $filters['category_id']
            : null;
        $fundSourceId = isset($filters['fund_source_id']) && is_numeric($filters['fund_source_id']) && (int) $filters['fund_source_id'] > 0
            ? (int) $filters['fund_source_id']
            : null;
        $statusFilter = in_array($filters['status'] ?? null, ['posted', 'void'], true)
            ? (string) $filters['status']
            : null;
        $minAmount = isset($filters['min_amount']) && is_numeric($filters['min_amount']) && (int) $filters['min_amount'] >= 0
            ? (int) $filters['min_amount']
            : null;
        $maxAmount = isset($filters['max_amount']) && is_numeric($filters['max_amount']) && (int) $filters['max_amount'] >= 0
            ? (int) $filters['max_amount']
            : null;
        $transferFilter = in_array($filters['transfer'] ?? null, ['only', 'exclude'], true)
            ? (string) $filters['transfer']
            : null;

        $hasActiveFilters = $q !== ''
            || $categoryId !== null
            || $fundSourceId !== null
            || $statusFilter !== null
            || $minAmount !== null
            || $maxAmount !== null
            || $transferFilter !== null;

        $rows = array_values(array_filter(
            $allRows,
            function (array $row) use ($filterType, $q, $categoryId, $fundSourceId, $statusFilter, $minAmount, $maxAmount, $transferFilter): bool {
                if ($filterType !== null && $row['type'] !== $filterType->value) {
                    return false;
                }

                if ($categoryId !== null && ($row['category']['id'] ?? null) !== $categoryId) {
                    return false;
                }

                if ($fundSourceId !== null && ($row['fund_source']['id'] ?? null) !== $fundSourceId) {
                    return false;
                }

                if ($statusFilter !== null && $row['status'] !== $statusFilter) {
                    return false;
                }

                if ($minAmount !== null && (int) $row['amount'] < $minAmount) {
                    return false;
                }

                if ($maxAmount !== null && (int) $row['amount'] > $maxAmount) {
                    return false;
                }

                if ($transferFilter === 'only' && ! $row['is_transfer']) {
                    return false;
                }

                if ($transferFilter === 'exclude' && $row['is_transfer']) {
                    return false;
                }

                if ($q !== '') {
                    $haystacks = [
                        (string) $row['description'],
                        (string) ($row['counterparty'] ?? ''),
                        (string) ($row['reference_no'] ?? ''),
                        '#'.$row['id'],
                        (string) $row['id'],
                    ];

                    $matched = false;
                    foreach ($haystacks as $value) {
                        if ($value !== '' && str_contains(mb_strtolower($value), $q)) {
                            $matched = true;
                            break;
                        }
                    }

                    if (! $matched) {
                        return false;
                    }
                }

                return true;
            },
        ));

        $filteredPostedTotal = 0;
        $filteredPostedCount = 0;
        $filteredVoidCount = 0;
        foreach ($rows as $row) {
            if ($row['status'] === TransactionStatus::Posted->value) {
                if ($transferFilter === 'only' || $row['affects_totals']) {
                    $filteredPostedTotal += (int) $row['amount'];
                }
                $filteredPostedCount++;
            } else {
                $filteredVoidCount++;
            }
        }

        return [
            'period' => $resolvedPeriod,
            'account_id' => $accountId,
            'is_period_closed' => $isClosed,
            'has_active_filters' => $hasActiveFilters,
            'opening_balance' => $openingBalance,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'closing_balance' => $openingBalance + $totalIn - $totalOut,
            'posted_count' => $postedCount,
            'void_count' => $voidCount,
            'filtered_posted_total' => $filteredPostedTotal,
            'filtered_posted_count' => $filteredPostedCount,
            'filtered_void_count' => $filteredVoidCount,
            'rows' => $rows,
        ];
    }

    /**
     * Rekap saldo seluruh akun untuk satu periode tanpa query N+1.
     *
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     type: string,
     *     is_active: bool,
     *     opening_date: string,
     *     opening_balance: int,
     *     period_in: int,
     *     period_out: int,
     *     closing_balance: int
     * }>
     */
    public function getAccountBalancesForPeriod(string $period): array
    {
        $bounds = $this->getPeriodBounds($period);

        $accounts = Account::query()
            ->orderByDesc('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $priorByAccount = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->whereDate('trx_date', '<', $bounds['start'])
            ->groupBy('account_id')
            ->selectRaw('account_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) AS total_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) AS total_out")
            ->get()
            ->keyBy('account_id');

        $periodByAccount = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->whereBetween('trx_date', [$bounds['start'], $bounds['end']])
            ->groupBy('account_id')
            ->selectRaw('account_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) AS total_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) AS total_out")
            ->get()
            ->keyBy('account_id');

        $result = [];
        foreach ($accounts as $account) {
            $baseOpening = $account->opening_date->format('Y-m-d') <= $bounds['end']
                ? $account->opening_balance
                : 0;

            $prior = $priorByAccount->get($account->id);
            $priorNet = (int) ($prior->total_in ?? 0) - (int) ($prior->total_out ?? 0);

            $inPeriod = $periodByAccount->get($account->id);
            $periodIn = (int) ($inPeriod->total_in ?? 0);
            $periodOut = (int) ($inPeriod->total_out ?? 0);

            $opening = $baseOpening + $priorNet;

            $result[] = [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'is_active' => $account->is_active,
                'opening_date' => $account->opening_date->format('Y-m-d'),
                'opening_balance' => $opening,
                'period_in' => $periodIn,
                'period_out' => $periodOut,
                'closing_balance' => $opening + $periodIn - $periodOut,
            ];
        }

        return $result;
    }

    /**
     * FR-LED-03 & FR-LED-04: Ringkasan dashboard yang dijamin identik dengan Buku Kas.
     *
     * @return array<string, mixed>
     */
    public function getDashboardSummary(string $period, ?int $accountId = null): array
    {
        $resolvedPeriod = $this->resolvePeriod($period);
        $ledger = $this->getLedger($resolvedPeriod, $accountId);

        $weeklyBuckets = [
            ['label' => 'Minggu 1 (1–7)', 'short_label' => 'M1', 'total_in' => 0, 'total_out' => 0],
            ['label' => 'Minggu 2 (8–14)', 'short_label' => 'M2', 'total_in' => 0, 'total_out' => 0],
            ['label' => 'Minggu 3 (15–21)', 'short_label' => 'M3', 'total_in' => 0, 'total_out' => 0],
            ['label' => 'Minggu 4 (22–akhir)', 'short_label' => 'M4', 'total_in' => 0, 'total_out' => 0],
        ];

        $categoryTotals = [];
        $fundSourceTotals = [];

        foreach ($ledger['rows'] as $row) {
            if ($row['status'] !== TransactionStatus::Posted->value) {
                continue;
            }
            if ($accountId === null && ! empty($row['is_transfer'])) {
                continue;
            }
            $day = (int) substr((string) $row['trx_date'], 8, 2);
            $bucketIndex = match (true) {
                $day <= 7 => 0,
                $day <= 14 => 1,
                $day <= 21 => 2,
                default => 3,
            };

            $amount = (int) $row['amount'];

            if ($row['type'] === TransactionType::In->value) {
                $weeklyBuckets[$bucketIndex]['total_in'] += $amount;
            } else {
                $weeklyBuckets[$bucketIndex]['total_out'] += $amount;

                $catName = (string) ($row['category']['name'] ?? 'Lainnya');
                if (! isset($categoryTotals[$catName])) {
                    $categoryTotals[$catName] = ['category_name' => $catName, 'total' => 0, 'count' => 0];
                }
                $categoryTotals[$catName]['total'] += $amount;
                $categoryTotals[$catName]['count']++;
            }

            $srcName = (string) ($row['fund_source']['name'] ?? 'Lainnya');
            if (! isset($fundSourceTotals[$srcName])) {
                $fundSourceTotals[$srcName] = ['name' => $srcName, 'total_in' => 0, 'total_out' => 0];
            }
            if ($row['type'] === TransactionType::In->value) {
                $fundSourceTotals[$srcName]['total_in'] += $amount;
            } else {
                $fundSourceTotals[$srcName]['total_out'] += $amount;
            }
        }

        usort($categoryTotals, fn (array $a, array $b): int => $b['total'] <=> $a['total']);
        $topExpenseCategories = array_map(
            fn (array $item): array => [
                ...$item,
                'share_pct' => $ledger['total_out'] > 0
                    ? round(($item['total'] / $ledger['total_out']) * 100, 1)
                    : 0.0,
            ],
            array_slice($categoryTotals, 0, 6),
        );

        usort($fundSourceTotals, fn (array $a, array $b): int => ($b['total_in'] + $b['total_out']) <=> ($a['total_in'] + $a['total_out']));
        $fundSourceSummary = array_map(
            fn (array $item): array => [
                ...$item,
                'net_flow' => $item['total_in'] - $item['total_out'],
            ],
            array_values($fundSourceTotals),
        );

        $prevMonthCarbon = CarbonImmutable::createFromFormat('Y-m-d', $resolvedPeriod.'-01', 'Asia/Jakarta')->subMonthNoOverflow();
        $prevPeriod = $prevMonthCarbon->format('Y-m');
        $prevLedger = $this->getLedger($prevPeriod, $accountId);

        $calcPct = static function (int $current, int $previous): ?float {
            if ($previous === 0) {
                return null;
            }

            return round((($current - $previous) / abs($previous)) * 100, 1);
        };

        $comparison = [
            'prev_period' => $prevPeriod,
            'prev_period_label' => $prevMonthCarbon->locale('id')->translatedFormat('M Y'),
            'prev_total_in' => $prevLedger['total_in'],
            'prev_total_out' => $prevLedger['total_out'],
            'prev_closing_balance' => $prevLedger['closing_balance'],
            'in_diff' => $ledger['total_in'] - $prevLedger['total_in'],
            'out_diff' => $ledger['total_out'] - $prevLedger['total_out'],
            'balance_diff' => $ledger['closing_balance'] - $prevLedger['closing_balance'],
            'in_change_pct' => $calcPct($ledger['total_in'], $prevLedger['total_in']),
            'out_change_pct' => $calcPct($ledger['total_out'], $prevLedger['total_out']),
            'balance_change_pct' => $calcPct($ledger['closing_balance'], $prevLedger['closing_balance']),
        ];

        $sixMonthTrend = $this->buildSixMonthTrend($resolvedPeriod, $accountId);
        $latestTransactions = array_slice(array_reverse($ledger['rows']), 0, 8);

        $sparklineIn = array_map(fn (array $m): int => (int) $m['total_in'], $sixMonthTrend);
        $sparklineOut = array_map(fn (array $m): int => (int) $m['total_out'], $sixMonthTrend);
        $sparklineBalance = [];
        if ($sixMonthTrend !== []) {
            $runningEndBalance = $this->getOpeningBalanceForPeriod($sixMonthTrend[0]['period'], $accountId);
            foreach ($sixMonthTrend as $bucket) {
                $runningEndBalance += (int) $bucket['total_in'] - (int) $bucket['total_out'];
                $sparklineBalance[] = $runningEndBalance;
            }
        }

        $closingBalance = (int) $ledger['closing_balance'];
        $expenseMonths = array_values(array_filter(
            array_map(fn (array $m): int => (int) $m['total_out'], $sixMonthTrend),
            fn (int $val): bool => $val > 0,
        ));
        $avgMonthlyExpense = $expenseMonths !== []
            ? intdiv(array_sum($expenseMonths), count($expenseMonths))
            : 0;
        $runwayMonths = match (true) {
            $closingBalance <= 0 => 0.0,
            $avgMonthlyExpense > 0 => round($closingBalance / $avgMonthlyExpense, 1),
            default => null,
        };
        $cashHealthStatus = match (true) {
            $closingBalance <= 0 || ($runwayMonths !== null && $runwayMonths < 1.0) => 'critical',
            $runwayMonths !== null && $runwayMonths < 3.0 => 'watch',
            default => 'healthy',
        };

        return [
            'period' => $resolvedPeriod,
            'account_id' => $accountId,
            'is_period_closed' => $ledger['is_period_closed'],
            'opening_balance' => $ledger['opening_balance'],
            'total_in' => $ledger['total_in'],
            'total_out' => $ledger['total_out'],
            'closing_balance' => $ledger['closing_balance'],
            'posted_count' => $ledger['posted_count'],
            'void_count' => $ledger['void_count'],
            'comparison' => $comparison,
            'top_expense_categories' => $topExpenseCategories,
            'fund_source_summary' => $fundSourceSummary,
            'weekly_cashflow' => $weeklyBuckets,
            'monthly_cashflow' => $sixMonthTrend,
            'sparklines' => [
                'in' => $sparklineIn,
                'out' => $sparklineOut,
                'balance' => $sparklineBalance,
            ],
            'cash_health' => [
                'status' => $cashHealthStatus,
                'runway_months' => $runwayMonths,
                'avg_monthly_expense' => $avgMonthlyExpense,
                'months_sampled' => count($expenseMonths),
            ],
            'recent_transactions' => $latestTransactions,
            'account_balances' => $this->getAccountBalancesForPeriod($resolvedPeriod),
        ];
    }

    /**
     * Saldo terkini per akun (opening_balance + total masuk - total keluar transaksi posted).
     *
     * @return array<int, int>
     */
    public function getCurrentAccountBalances(): array
    {
        $accounts = Account::query()->get(['id', 'opening_balance']);
        $aggregates = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->groupBy('account_id')
            ->selectRaw('account_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) AS total_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) AS total_out")
            ->get()
            ->keyBy('account_id');

        $balances = [];
        foreach ($accounts as $account) {
            $agg = $aggregates->get($account->id);
            $balances[$account->id] = (int) $account->opening_balance
                + (int) ($agg->total_in ?? 0)
                - (int) ($agg->total_out ?? 0);
        }

        return $balances;
    }

    /**
     * BR-06 & FR-TRX-09: Simulasikan risiko saldo Kas Tunai menjadi negatif sepanjang lini waktu akun.
     *
     * @param  array{trx_date: string, type: TransactionType, amount: int}|null  $candidate
     * @return array{is_negative: bool, projected_balance: int, min_balance: int}
     */
    public function evaluateCashNegativeRisk(Account $account, ?Transaction $excluding = null, ?array $candidate = null): array
    {
        if ($account->type !== AccountType::Cash) {
            return [
                'is_negative' => false,
                'projected_balance' => 0,
                'min_balance' => 0,
            ];
        }

        return $this->evaluateAccountNegativeRisk($account, $excluding, $candidate);
    }

    /**
     * Simulasikan risiko saldo negatif untuk semua jenis akun (Rekening Bank & Kas Tunai).
     *
     * @param  array{trx_date: string, type: TransactionType, amount: int}|null  $candidate
     * @return array{is_negative: bool, projected_balance: int, min_balance: int}
     */
    public function evaluateAccountNegativeRisk(Account $account, ?Transaction $excluding = null, ?array $candidate = null): array
    {

        /** @var Collection<int, Transaction> $existing */
        $existing = Transaction::query()
            ->where('account_id', $account->id)
            ->where('status', TransactionStatus::Posted->value)
            ->when($excluding !== null, fn ($query) => $query->whereKeyNot($excluding->id))
            ->orderBy('trx_date')
            ->orderBy('id')
            ->get(['id', 'trx_date', 'type', 'amount']);

        $events = [];
        $candidateInserted = $candidate === null;

        foreach ($existing as $trx) {
            $trxDate = $trx->trx_date->format('Y-m-d');
            if (! $candidateInserted && $trxDate > $candidate['trx_date']) {
                $events[] = [
                    'type' => $candidate['type'],
                    'amount' => (int) $candidate['amount'],
                ];
                $candidateInserted = true;
            }

            $events[] = [
                'type' => $trx->type,
                'amount' => $trx->amount,
            ];
        }

        if (! $candidateInserted && $candidate !== null) {
            $events[] = [
                'type' => $candidate['type'],
                'amount' => (int) $candidate['amount'],
            ];
        }

        $running = $account->opening_balance;
        $minBalance = $running;

        foreach ($events as $event) {
            if ($event['type'] === TransactionType::In) {
                $running += $event['amount'];
            } else {
                $running -= $event['amount'];
            }
            if ($running < $minBalance) {
                $minBalance = $running;
            }
        }

        return [
            'is_negative' => $minBalance < 0,
            'projected_balance' => $running,
            'min_balance' => $minBalance,
        ];
    }

    /**
     * Agregasi 6 bulan terakhir di PHP agar portabel antara MySQL 8 & MariaDB tanpa DATE_FORMAT().
     *
     * @return array<int, array{period: string, label: string, total_in: int, total_out: int}>
     */
    private function buildSixMonthTrend(string $period, ?int $accountId): array
    {
        $end = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01', 'Asia/Jakarta')->endOfMonth();
        $start = $end->startOfMonth()->subMonths(5);

        $buckets = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');
            $buckets[$key] = [
                'period' => $key,
                'label' => $month->locale('id')->translatedFormat('M y'),
                'total_in' => 0,
                'total_out' => 0,
            ];
        }

        $rows = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->whereBetween('trx_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
            ->when($accountId === null, fn ($query) => $query->where('source', '!=', TransactionSource::Transfer->value))
            ->get(['trx_date', 'type', 'amount']);

        foreach ($rows as $row) {
            $key = $row->trx_date->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }

            if ($row->type === TransactionType::In) {
                $buckets[$key]['total_in'] += $row->amount;
            } else {
                $buckets[$key]['total_out'] += $row->amount;
            }
        }

        return array_values($buckets);
    }
}
