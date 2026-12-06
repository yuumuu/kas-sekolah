<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-LED-01..05 & Lampiran B: Buku Kas, Kas Masuk, dan Kas Keluar.
 */
class LedgerController extends Controller
{
    public function index(Request $request, LedgerService $ledgerService): Response
    {
        return $this->renderLedger($request, $ledgerService, 'all', null);
    }

    public function income(Request $request, LedgerService $ledgerService): Response
    {
        return $this->renderLedger($request, $ledgerService, 'in', TransactionType::In);
    }

    public function expense(Request $request, LedgerService $ledgerService): Response
    {
        return $this->renderLedger($request, $ledgerService, 'out', TransactionType::Out);
    }

    private function renderLedger(
        Request $request,
        LedgerService $ledgerService,
        string $mode,
        ?TransactionType $filterType,
    ): Response {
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

        return Inertia::render('ledger/Index', [
            'ledger' => $ledgerService->getLedger($period, $accountId, $filterType),
            'accounts' => $accounts,
            'filters' => [
                'period' => $period,
                'account_id' => $accountId,
            ],
            'mode' => $mode,
        ]);
    }
}
