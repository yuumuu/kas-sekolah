<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-LED-03 & FR-LED-04: Dashboard ringkasan periode (seluruh angka dari LedgerService).
 */
class DashboardController extends Controller
{
    public function index(Request $request, LedgerService $ledgerService): Response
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

        return Inertia::render('Dashboard', [
            'summary' => $ledgerService->getDashboardSummary($period, $accountId),
            'accounts' => $accounts,
            'filters' => [
                'period' => $period,
                'account_id' => $accountId,
            ],
        ]);
    }
}
