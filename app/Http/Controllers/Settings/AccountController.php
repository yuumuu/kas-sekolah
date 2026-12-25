<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('create', Account::class);

        $accounts = Account::query()
            ->withCount('transactions')
            ->orderByDesc('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Account $a) => [
                'id' => $a->id,
                'name' => $a->name,
                'type' => $a->type->value,
                'opening_balance' => $a->opening_balance,
                'opening_date' => $a->opening_date->format('Y-m-d'),
                'is_active' => $a->is_active,
                'is_opening_locked' => $a->transactions_count > 0,
                'transactions_count' => $a->transactions_count,
            ]);

        return Inertia::render('settings/Accounts', [
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request, AccountService $service): RedirectResponse
    {
        Gate::authorize('create', Account::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(AccountType::class)],
            'opening_balance' => ['required', 'integer', 'min:0'],
            'opening_date' => ['required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $service->create($validated, $request->user(), $request->ip());

        return back()->with('success', 'Akun kas berhasil ditambahkan.');
    }

    public function update(Request $request, Account $account, AccountService $service): RedirectResponse
    {
        Gate::authorize('update', $account);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(AccountType::class)],
            'opening_balance' => ['required', 'integer', 'min:0'],
            'opening_date' => ['required', 'date'],
            'is_active' => ['required', 'boolean'],
        ]);

        $service->update($account, $validated, $request->user(), $request->ip());

        return back()->with('success', 'Akun kas berhasil diperbarui.');
    }

    public function toggleActive(Request $request, Account $account, AccountService $service): RedirectResponse
    {
        Gate::authorize('update', $account);

        $updated = $service->toggleActive($account, $request->user(), $request->ip());
        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun kas berhasil {$label}.");
    }

    public function destroy(Request $request, Account $account, AccountService $service): RedirectResponse
    {
        Gate::authorize('delete', $account);

        $service->delete($account, $request->user(), $request->ip());

        return back()->with('success', 'Akun kas berhasil dihapus.');
    }
}
