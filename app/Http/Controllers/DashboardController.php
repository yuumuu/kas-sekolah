<?php

namespace App\Http\Controllers;

use App\Enums\BudgetPeriodType;
use App\Models\Account;
use App\Services\BudgetService;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-LED-03 & FR-LED-04: Dashboard ringkasan periode (seluruh angka dari LedgerService).
 */
class DashboardController extends Controller
{
    public function index(Request $request, LedgerService $ledgerService, BudgetService $budgetService): Response
    {
        $period = $ledgerService->resolvePeriod($request->query('period'));
        $rawAccountId = $request->query('account_id');
        $accountId = is_numeric($rawAccountId) && (int) $rawAccountId > 0 ? (int) $rawAccountId : null;

        if ($accountId !== null && ! Account::query()->whereKey($accountId)->exists()) {
            $accountId = null;
        }

        $accounts = Account::query()
            ->orderByDesc('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Account $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'is_active' => $account->is_active,
            ]);

        $budgetSummary = $budgetService->getSummary(BudgetPeriodType::Monthly, $period);
        $rowsCount = count($budgetSummary['rows']);
        $okCount = max(0, $rowsCount - (int) $budgetSummary['warning_count'] - (int) $budgetSummary['exceeded_count']);

        return Inertia::render('Dashboard', [
            'summary' => $ledgerService->getDashboardSummary($period, $accountId),
            'budgetOverview' => [
                'period_key' => $budgetSummary['period_key'],
                'period_label' => $budgetSummary['period_label'],
                'total_budget' => $budgetSummary['total_budget'],
                'total_realized' => $budgetSummary['total_realized'],
                'overall_pct' => $budgetSummary['overall_pct'],
                'warning_count' => $budgetSummary['warning_count'],
                'exceeded_count' => $budgetSummary['exceeded_count'],
                'ok_count' => $okCount,
                'rows_count' => $rowsCount,
            ],
            'accounts' => $accounts,
            'filters' => [
                'period' => $period,
                'account_id' => $accountId,
            ],
        ]);
    }
}
