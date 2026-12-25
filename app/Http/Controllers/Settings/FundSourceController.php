<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\FundSource;
use App\Services\FundSourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FundSourceController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('create', FundSource::class);

        $fundSources = FundSource::query()
            ->withCount('transactions')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (FundSource $f) => [
                'id' => $f->id,
                'name' => $f->name,
                'is_active' => $f->is_active,
                'is_used' => $f->transactions_count > 0,
            ]);

        return Inertia::render('settings/FundSources', [
            'fundSources' => $fundSources,
        ]);
    }

    public function store(Request $request, FundSourceService $service): RedirectResponse
    {
        Gate::authorize('create', FundSource::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:fund_sources,name'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $service->create($validated, $request->user(), $request->ip());

        return back()->with('success', 'Sumber dana berhasil ditambahkan.');
    }

    public function update(Request $request, FundSource $fundSource, FundSourceService $service): RedirectResponse
    {
        Gate::authorize('update', $fundSource);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('fund_sources', 'name')->ignore($fundSource->id)],
            'is_active' => ['required', 'boolean'],
        ]);

        $service->update($fundSource, $validated, $request->user(), $request->ip());

        return back()->with('success', 'Sumber dana berhasil diperbarui.');
    }

    public function toggleActive(Request $request, FundSource $fundSource, FundSourceService $service): RedirectResponse
    {
        Gate::authorize('update', $fundSource);

        $updated = $service->toggleActive($fundSource, $request->user(), $request->ip());
        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Sumber dana berhasil {$label}.");
    }

    public function destroy(Request $request, FundSource $fundSource, FundSourceService $service): RedirectResponse
    {
        Gate::authorize('delete', $fundSource);

        $service->delete($fundSource, $request->user(), $request->ip());

        return back()->with('success', 'Sumber dana berhasil dihapus.');
    }
}
