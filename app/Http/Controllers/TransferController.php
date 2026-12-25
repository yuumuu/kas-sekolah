<?php

namespace App\Http\Controllers;

use App\Http\Requests\Transactions\StoreTransferRequest;
use App\Models\Account;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Services\LedgerService;
use App\Services\TransferService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-TRX-08 (Fase 2): Controller tipis untuk transfer antar akun kas.
 */
class TransferController extends Controller
{
    public function create(LedgerService $ledgerService): Response
    {
        Gate::authorize('create', Transaction::class);

        $today = CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d');
        $balances = $ledgerService->getCurrentAccountBalances();

        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Account $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'opening_date' => $account->opening_date->format('Y-m-d'),
                'is_active' => $account->is_active,
                'current_balance' => (int) ($balances[$account->id] ?? $account->opening_balance),
            ])
            ->all();

        $fundSources = FundSource::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (FundSource $source) => [
                'id' => $source->id,
                'name' => $source->name,
                'is_active' => $source->is_active,
            ])
            ->all();

        return Inertia::render('transactions/Transfer', [
            'defaultDate' => $today,
            'accounts' => $accounts,
            'fundSources' => $fundSources,
        ]);
    }

    public function checkWarnings(Request $request, TransferService $service): JsonResponse
    {
        Gate::authorize('create', Transaction::class);

        return response()->json($service->checkWarnings(
            $request->only(['trx_date', 'from_account_id', 'amount']),
        ));
    }

    public function store(StoreTransferRequest $request, TransferService $service): RedirectResponse
    {
        $files = $request->file('attachments', []);
        $fileList = is_array($files) ? $files : [];

        $result = $service->create(
            data: $request->validated(),
            files: $fileList,
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('transactions.show', ['transaction' => $result['out']->id])
            ->with('success', 'Transfer antar akun berhasil dicatat sebagai pasangan transaksi keluar dan masuk.');
    }
}
