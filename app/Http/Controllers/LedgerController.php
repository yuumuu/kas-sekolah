<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\FundSource;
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

        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawCategoryId = $request->query('category_id');
        $categoryId = is_numeric($rawCategoryId) && (int) $rawCategoryId > 0 ? (int) $rawCategoryId : null;
        $rawFundSourceId = $request->query('fund_source_id');
        $fundSourceId = is_numeric($rawFundSourceId) && (int) $rawFundSourceId > 0 ? (int) $rawFundSourceId : null;
        $status = in_array($request->query('status'), ['posted', 'void'], true) ? (string) $request->query('status') : null;
        $rawMinAmount = $request->query('min_amount');
        $minAmount = is_numeric($rawMinAmount) && (int) $rawMinAmount >= 0 ? (int) $rawMinAmount : null;
        $rawMaxAmount = $request->query('max_amount');
        $maxAmount = is_numeric($rawMaxAmount) && (int) $rawMaxAmount >= 0 ? (int) $rawMaxAmount : null;
        $transfer = in_array($request->query('transfer'), ['only', 'exclude'], true) ? (string) $request->query('transfer') : null;

        $advancedFilters = [
            'q' => $q !== '' ? $q : null,
            'category_id' => $categoryId,
            'fund_source_id' => $fundSourceId,
            'status' => $status,
            'min_amount' => $minAmount,
            'max_amount' => $maxAmount,
            'transfer' => $transfer,
        ];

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

        $categories = Category::query()
            ->orderByDesc('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
                'is_active' => $category->is_active,
            ]);

        $fundSources = FundSource::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (FundSource $source) => [
                'id' => $source->id,
                'name' => $source->name,
                'is_active' => $source->is_active,
            ]);

        return Inertia::render('ledger/Index', [
            'ledger' => $ledgerService->getLedger($period, $accountId, $filterType, $advancedFilters),
            'accounts' => $accounts,
            'categories' => $categories,
            'fundSources' => $fundSources,
            'filters' => [
                'period' => $period,
                'account_id' => $accountId,
                'q' => $q,
                'category_id' => $categoryId,
                'fund_source_id' => $fundSourceId,
                'status' => $status,
                'min_amount' => $minAmount,
                'max_amount' => $maxAmount,
                'transfer' => $transfer,
            ],
            'mode' => $mode,
        ]);
    }
}
