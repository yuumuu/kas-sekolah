<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fondasi Dashboard M1 (perhitungan arus kas & buku kas lengkap menyusul di M2).
 */
class DashboardController extends Controller
{
    public function index(): Response
    {
        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Account $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'opening_balance' => $account->opening_balance,
                'opening_date' => $account->opening_date->format('Y-m-d'),
            ]);

        return Inertia::render('Dashboard', [
            'accounts' => $accounts,
            'counts' => [
                'accounts' => $accounts->count(),
                'categories' => Category::query()->where('is_active', true)->count(),
                'fund_sources' => FundSource::query()->where('is_active', true)->count(),
                'users' => User::query()->where('is_active', true)->count(),
            ],
            'currentPeriod' => now()->format('Y-m'),
        ]);
    }
}
