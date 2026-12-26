<?php

namespace App\Services;

use App\Enums\BudgetPeriodType;
use App\Enums\CategoryType;
use App\Enums\TransactionSource;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * F2-M3 (A3): Layanan manajemen anggaran vs realisasi (bulanan & tahunan per kategori).
 * Realisasi mengecualikan transaksi void (BR-02) dan transfer antar akun (A2).
 */
class BudgetService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly AppNotificationService $notificationService,
    ) {}

    public function resolvePeriodKey(BudgetPeriodType $periodType, ?string $periodKey): string
    {
        $raw = is_string($periodKey) ? trim($periodKey) : '';

        if ($periodType === BudgetPeriodType::Yearly) {
            if (preg_match('/^(\d{4})$/', $raw, $m) === 1) {
                $year = (int) $m[1];
                if ($year >= 2000 && $year <= 2100) {
                    return $raw;
                }
            }

            return CarbonImmutable::now('Asia/Jakarta')->format('Y');
        }

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $raw) === 1) {
            return $raw;
        }

        return CarbonImmutable::now('Asia/Jakarta')->format('Y-m');
    }

    /**
     * @return array{start: string, end: string, label: string}
     */
    public function getPeriodBounds(BudgetPeriodType $periodType, string $periodKey): array
    {
        if ($periodType === BudgetPeriodType::Yearly) {
            $year = (int) $periodKey;

            return [
                'start' => sprintf('%04d-01-01', $year),
                'end' => sprintf('%04d-12-31', $year),
                'label' => "Tahun {$year}",
            ];
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d', $periodKey.'-01', 'Asia/Jakarta');

        return [
            'start' => $start->startOfMonth()->format('Y-m-d'),
            'end' => $start->endOfMonth()->format('Y-m-d'),
            'label' => $start->locale('id')->translatedFormat('F Y'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary(BudgetPeriodType $periodType, ?string $rawPeriodKey = null): array
    {
        $periodKey = $this->resolvePeriodKey($periodType, $rawPeriodKey);
        $bounds = $this->getPeriodBounds($periodType, $periodKey);

        $budgets = Budget::query()
            ->with('category:id,name,type,is_active')
            ->where('period_type', $periodType->value)
            ->where('period_key', $periodKey)
            ->orderBy('category_id')
            ->get();

        // 1 query agregasi portabel MySQL 8 / MariaDB untuk seluruh kategori pengeluaran aktif non-transfer.
        $realizedByCategory = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->where('type', TransactionType::Out->value)
            ->where('source', '!=', TransactionSource::Transfer->value)
            ->whereBetween('trx_date', [$bounds['start'], $bounds['end']])
            ->groupBy('category_id')
            ->selectRaw('category_id')
            ->selectRaw('COALESCE(SUM(amount), 0) AS total_amount')
            ->pluck('total_amount', 'category_id');

        $rows = [];
        $budgetedCategoryIds = [];
        $totalBudget = 0;
        $totalRealized = 0;
        $warningCount = 0;
        $exceededCount = 0;

        foreach ($budgets as $budget) {
            $budgetedCategoryIds[] = $budget->category_id;
            $budgetAmount = (int) $budget->amount;
            $realizedAmount = (int) ($realizedByCategory[$budget->category_id] ?? 0);
            $remainingAmount = $budgetAmount - $realizedAmount;
            $usagePct = $budgetAmount > 0 ? round(($realizedAmount / $budgetAmount) * 100, 1) : 0.0;

            $status = match (true) {
                $usagePct >= 100.0 => 'exceeded',
                $usagePct >= 80.0 => 'warning',
                default => 'ok',
            };

            if ($status === 'exceeded') {
                $exceededCount++;
            } elseif ($status === 'warning') {
                $warningCount++;
            }

            $totalBudget += $budgetAmount;
            $totalRealized += $realizedAmount;

            $rows[] = [
                'id' => $budget->id,
                'category_id' => $budget->category_id,
                'category_name' => $budget->category?->name ?? 'Kategori',
                'category_is_active' => (bool) ($budget->category?->is_active ?? false),
                'budget_amount' => $budgetAmount,
                'realized_amount' => $realizedAmount,
                'remaining_amount' => $remainingAmount,
                'usage_pct' => $usagePct,
                'status' => $status,
                'notes' => $budget->notes,
            ];
        }

        // Kategori pengeluaran aktif yang memiliki realisasi namun belum punya anggaran.
        $unbudgeted = [];
        $unbudgetedIds = [];
        foreach ($realizedByCategory as $catId => $amount) {
            if ((int) $amount > 0 && ! in_array((int) $catId, $budgetedCategoryIds, true)) {
                $unbudgetedIds[] = (int) $catId;
            }
        }

        if ($unbudgetedIds !== []) {
            $categories = Category::query()
                ->whereIn('id', $unbudgetedIds)
                ->where('type', CategoryType::Out->value)
                ->orderBy('name')
                ->get(['id', 'name']);

            foreach ($categories as $category) {
                $unbudgeted[] = [
                    'category_id' => $category->id,
                    'category_name' => $category->name,
                    'realized_amount' => (int) ($realizedByCategory[$category->id] ?? 0),
                ];
            }
        }

        $overallPct = $totalBudget > 0 ? round(($totalRealized / $totalBudget) * 100, 1) : 0.0;
        $totalRemaining = $totalBudget - $totalRealized;
        $okCount = max(0, count($rows) - $warningCount - $exceededCount);

        $prevPeriodKey = $this->getPreviousPeriodKey($periodType, $periodKey);
        $prevBounds = $this->getPeriodBounds($periodType, $prevPeriodKey);

        $prevTotalRealized = (int) Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->where('type', TransactionType::Out->value)
            ->where('source', '!=', TransactionSource::Transfer->value)
            ->whereBetween('trx_date', [$prevBounds['start'], $prevBounds['end']])
            ->sum('amount');

        $prevBudgetCount = Budget::query()
            ->where('period_type', $periodType->value)
            ->where('period_key', $prevPeriodKey)
            ->count();

        $realizedChangePct = $prevTotalRealized > 0
            ? round((($totalRealized - $prevTotalRealized) / $prevTotalRealized) * 100, 1)
            : null;

        $realizedSparkline = $this->buildRealizedSparkline($periodType, $periodKey);

        $daysInMonth = null;
        $daysElapsed = null;
        $remainingDays = null;
        $monthProgressPct = null;
        $dailyRemainingAllowance = null;

        if ($periodType === BudgetPeriodType::Monthly) {
            $today = CarbonImmutable::now('Asia/Jakarta');
            $periodStart = CarbonImmutable::createFromFormat('Y-m-d', $periodKey.'-01', 'Asia/Jakarta');
            $daysInMonth = $periodStart->daysInMonth;

            if ($periodKey === $today->format('Y-m')) {
                $daysElapsed = (int) $today->format('j');
                $remainingDays = max(0, $daysInMonth - $daysElapsed);
                $monthProgressPct = round(($daysElapsed / $daysInMonth) * 100, 1);
                if ($remainingDays > 0 && $totalRemaining > 0) {
                    $dailyRemainingAllowance = intdiv($totalRemaining, $remainingDays);
                }
            }
        }

        return [
            'period_type' => $periodType->value,
            'period_key' => $periodKey,
            'period_label' => $bounds['label'],
            'prev_period_key' => $prevPeriodKey,
            'prev_period_label' => $prevBounds['label'],
            'prev_total_realized' => $prevTotalRealized,
            'prev_budget_count' => $prevBudgetCount,
            'realized_change_pct' => $realizedChangePct,
            'realized_sparkline' => $realizedSparkline,
            'total_budget' => $totalBudget,
            'total_realized' => $totalRealized,
            'total_remaining' => $totalRemaining,
            'overall_pct' => $overallPct,
            'ok_count' => $okCount,
            'warning_count' => $warningCount,
            'exceeded_count' => $exceededCount,
            'unbudgeted_count' => count($unbudgeted),
            'days_in_month' => $daysInMonth,
            'days_elapsed' => $daysElapsed,
            'remaining_days' => $remainingDays,
            'month_progress_pct' => $monthProgressPct,
            'daily_remaining_allowance' => $dailyRemainingAllowance,
            'rows' => $rows,
            'unbudgeted' => $unbudgeted,
        ];
    }

    public function copyFromPreviousPeriod(
        BudgetPeriodType $periodType,
        string $targetPeriodKey,
        User $actor,
        ?string $ip = null,
    ): int {
        $targetPeriodKey = trim($targetPeriodKey);
        $this->assertValidPeriodKey($periodType, $targetPeriodKey);
        $prevPeriodKey = $this->getPreviousPeriodKey($periodType, $targetPeriodKey);

        $copiedBudgets = DB::transaction(function () use ($periodType, $prevPeriodKey, $targetPeriodKey, $actor, $ip): array {
            $sourceBudgets = Budget::query()
                ->where('period_type', $periodType->value)
                ->where('period_key', $prevPeriodKey)
                ->get();

            if ($sourceBudgets->isEmpty()) {
                return [];
            }

            $existingCategoryIds = Budget::query()
                ->where('period_type', $periodType->value)
                ->where('period_key', $targetPeriodKey)
                ->lockForUpdate()
                ->pluck('category_id')
                ->all();

            $created = [];
            foreach ($sourceBudgets as $source) {
                if (in_array($source->category_id, $existingCategoryIds, true)) {
                    continue;
                }

                $created[] = Budget::query()->create([
                    'category_id' => $source->category_id,
                    'period_type' => $periodType,
                    'period_key' => $targetPeriodKey,
                    'amount' => $source->amount,
                    'notes' => $source->notes,
                    'created_by' => $actor->id,
                ]);
            }

            if ($created !== []) {
                $this->auditService->record(
                    actor: $actor,
                    entity: $created[0],
                    action: 'budget.copied_from_previous',
                    newValues: [
                        'period_type' => $periodType->value,
                        'from_period' => $prevPeriodKey,
                        'to_period' => $targetPeriodKey,
                        'copied_count' => count($created),
                    ],
                    ip: $ip,
                );
            }

            return $created;
        });

        foreach ($copiedBudgets as $budget) {
            $this->evaluateThresholdAlertsForBudget($budget);
        }

        return count($copiedBudgets);
    }

    private function getPreviousPeriodKey(BudgetPeriodType $periodType, string $periodKey): string
    {
        if ($periodType === BudgetPeriodType::Yearly) {
            return (string) ((int) $periodKey - 1);
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $periodKey.'-01', 'Asia/Jakarta')
            ->subMonthNoOverflow()
            ->format('Y-m');
    }

    /**
     * Portabel MySQL 8 / MariaDB: agregasi total realisasi belanja per bulan/tahun di PHP.
     *
     * @return array<int, int>
     */
    private function buildRealizedSparkline(BudgetPeriodType $periodType, string $periodKey): array
    {
        if ($periodType === BudgetPeriodType::Yearly) {
            $endYear = (int) $periodKey;
            $startYear = $endYear - 3;
            $buckets = [];
            for ($y = $startYear; $y <= $endYear; $y++) {
                $buckets[(string) $y] = 0;
            }

            $rows = Transaction::query()
                ->where('status', TransactionStatus::Posted->value)
                ->where('type', TransactionType::Out->value)
                ->where('source', '!=', TransactionSource::Transfer->value)
                ->whereBetween('trx_date', [sprintf('%04d-01-01', $startYear), sprintf('%04d-12-31', $endYear)])
                ->get(['trx_date', 'amount']);

            foreach ($rows as $row) {
                $key = $row->trx_date->format('Y');
                if (isset($buckets[$key])) {
                    $buckets[$key] += $row->amount;
                }
            }

            return array_values($buckets);
        }

        $end = CarbonImmutable::createFromFormat('Y-m-d', $periodKey.'-01', 'Asia/Jakarta')->endOfMonth();
        $start = $end->startOfMonth()->subMonths(5);
        $buckets = [];
        for ($i = 0; $i < 6; $i++) {
            $buckets[$start->addMonths($i)->format('Y-m')] = 0;
        }

        $rows = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->where('type', TransactionType::Out->value)
            ->where('source', '!=', TransactionSource::Transfer->value)
            ->whereBetween('trx_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get(['trx_date', 'amount']);

        foreach ($rows as $row) {
            $key = $row->trx_date->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key] += $row->amount;
            }
        }

        return array_values($buckets);
    }

    /**
     * @param  array{
     *     category_id: int,
     *     period_type: string,
     *     period_key: string,
     *     amount: int,
     *     notes?: string|null
     * }  $data
     */
    public function upsert(array $data, User $actor, ?string $ip = null): Budget
    {
        $periodType = BudgetPeriodType::from($data['period_type']);
        $periodKey = trim($data['period_key']);
        $this->assertValidPeriodKey($periodType, $periodKey);

        $amount = (int) $data['amount'];
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal anggaran harus bilangan bulat Rupiah lebih dari 0.',
            ]);
        }

        $category = Category::query()->findOrFail((int) $data['category_id']);
        if ($category->type !== CategoryType::Out) {
            throw ValidationException::withMessages([
                'category_id' => 'Anggaran hanya dapat diatur untuk kategori pengeluaran.',
            ]);
        }

        $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;

        $budget = DB::transaction(function () use ($category, $periodType, $periodKey, $amount, $notes, $actor, $ip): Budget {
            $existing = Budget::query()
                ->where('category_id', $category->id)
                ->where('period_type', $periodType->value)
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                $budget = Budget::query()->create([
                    'category_id' => $category->id,
                    'period_type' => $periodType,
                    'period_key' => $periodKey,
                    'amount' => $amount,
                    'notes' => $notes,
                    'created_by' => $actor->id,
                ]);

                $this->auditService->record(
                    actor: $actor,
                    entity: $budget,
                    action: 'budget.created',
                    newValues: $this->snapshot($budget),
                    ip: $ip,
                );

                return $budget;
            }

            $oldValues = $this->snapshot($existing);

            $existing->update([
                'amount' => $amount,
                'notes' => $notes,
                'updated_by' => $actor->id,
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $existing,
                action: 'budget.updated',
                oldValues: $oldValues,
                newValues: $this->snapshot($existing),
                ip: $ip,
            );

            return $existing;
        });

        $this->evaluateThresholdAlertsForBudget($budget);

        return $budget->fresh(['category']);
    }

    public function delete(Budget $budget, User $actor, ?string $ip = null): void
    {
        DB::transaction(function () use ($budget, $actor, $ip): void {
            $this->auditService->record(
                actor: $actor,
                entity: $budget,
                action: 'budget.deleted',
                oldValues: $this->snapshot($budget),
                ip: $ip,
            );

            $budget->delete();
        });
    }

    public function evaluateThresholdAlertsForTransaction(Transaction $transaction): void
    {
        if (! Schema::hasTable('budgets') || ! Schema::hasTable('app_notifications')) {
            return;
        }

        if (! $transaction->isPosted() || $transaction->isTransfer() || $transaction->type !== TransactionType::Out) {
            return;
        }

        $monthlyKey = $transaction->trx_date->format('Y-m');
        $yearlyKey = $transaction->trx_date->format('Y');

        $budgets = Budget::query()
            ->with('category:id,name')
            ->where('category_id', $transaction->category_id)
            ->where(function ($query) use ($monthlyKey, $yearlyKey): void {
                $query->where(function ($q) use ($monthlyKey): void {
                    $q->where('period_type', BudgetPeriodType::Monthly->value)
                        ->where('period_key', $monthlyKey);
                })->orWhere(function ($q) use ($yearlyKey): void {
                    $q->where('period_type', BudgetPeriodType::Yearly->value)
                        ->where('period_key', $yearlyKey);
                });
            })
            ->get();

        foreach ($budgets as $budget) {
            $this->evaluateThresholdAlertsForBudget($budget);
        }
    }

    public function evaluateThresholdAlertsForBudget(Budget $budget): void
    {
        if (! Schema::hasTable('app_notifications')) {
            return;
        }

        $budget->loadMissing('category:id,name');
        $bounds = $this->getPeriodBounds($budget->period_type, $budget->period_key);

        $realized = (int) Transaction::query()
            ->where('category_id', $budget->category_id)
            ->where('status', TransactionStatus::Posted->value)
            ->where('type', TransactionType::Out->value)
            ->where('source', '!=', TransactionSource::Transfer->value)
            ->whereBetween('trx_date', [$bounds['start'], $bounds['end']])
            ->sum('amount');

        $amount = (int) $budget->amount;
        if ($amount <= 0) {
            return;
        }

        $pct = ($realized / $amount) * 100;
        $categoryName = $budget->category?->name ?? 'Kategori';
        $formattedRealized = 'Rp'.number_format($realized, 0, ',', '.');
        $formattedBudget = 'Rp'.number_format($amount, 0, ',', '.');
        $pctText = number_format($pct, 1, ',', '.').'%';
        $link = "/anggaran?period_type={$budget->period_type->value}&period_key={$budget->period_key}";

        if ($pct >= 100.0) {
            $this->notificationService->notifyActiveUsers(
                type: 'budget_exceeded',
                severity: 'danger',
                title: "Anggaran Terlampaui: {$categoryName}",
                message: "Realisasi {$bounds['label']} mencapai {$formattedRealized} dari anggaran {$formattedBudget} ({$pctText}).",
                linkUrl: $link,
                dedupeKey: "budget:exceeded:{$budget->id}:{$budget->period_key}",
            );
        } elseif ($pct >= 80.0) {
            $this->notificationService->notifyActiveUsers(
                type: 'budget_warning',
                severity: 'warning',
                title: "Anggaran Mendekati Batas: {$categoryName}",
                message: "Realisasi {$bounds['label']} mencapai {$formattedRealized} dari anggaran {$formattedBudget} ({$pctText}).",
                linkUrl: $link,
                dedupeKey: "budget:warning:{$budget->id}:{$budget->period_key}",
            );
        }
    }

    private function assertValidPeriodKey(BudgetPeriodType $periodType, string $periodKey): void
    {
        if ($periodType === BudgetPeriodType::Yearly) {
            if (preg_match('/^\d{4}$/', $periodKey) !== 1 || (int) $periodKey < 2000 || (int) $periodKey > 2100) {
                throw ValidationException::withMessages([
                    'period_key' => 'Format periode tahunan harus YYYY (contoh: 2026).',
                ]);
            }

            return;
        }

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodKey) !== 1) {
            throw ValidationException::withMessages([
                'period_key' => 'Format periode bulanan harus YYYY-MM (contoh: 2026-12).',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Budget $budget): array
    {
        return [
            'category_id' => $budget->category_id,
            'period_type' => $budget->period_type->value,
            'period_key' => $budget->period_key,
            'amount' => $budget->amount,
            'notes' => $budget->notes,
        ];
    }
}
