<?php

namespace App\Http\Controllers;

use App\Enums\BudgetPeriodType;
use App\Enums\CategoryType;
use App\Http\Requests\Budgets\StoreBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F2-M3 (A3): Controller tipis untuk pengelolaan anggaran vs realisasi (bulanan & tahunan).
 */
class BudgetController extends Controller
{
    public function index(Request $request, BudgetService $service): Response
    {
        Gate::authorize('viewAny', Budget::class);

        $periodType = BudgetPeriodType::tryFrom((string) $request->query('period_type', 'monthly'))
            ?? BudgetPeriodType::Monthly;
        $periodKey = $service->resolvePeriodKey(
            $periodType,
            is_string($request->query('period_key')) ? $request->query('period_key') : null,
        );

        $categories = Category::query()
            ->where('type', CategoryType::Out->value)
            ->where('is_active', true)
            ->where('name', '!=', 'Transfer Keluar')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'is_active'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
                'is_active' => $category->is_active,
            ])
            ->all();

        return Inertia::render('budgets/Index', [
            'summary' => $service->getSummary($periodType, $periodKey),
            'categories' => $categories,
            'filters' => [
                'period_type' => $periodType->value,
                'period_key' => $periodKey,
            ],
        ]);
    }

    public function store(StoreBudgetRequest $request, BudgetService $service): RedirectResponse
    {
        $service->upsert(
            data: $request->validated(),
            actor: $request->user(),
            ip: $request->ip(),
        );

        return back()->with('success', 'Anggaran kategori berhasil disimpan.');
    }

    public function copyPrevious(Request $request, BudgetService $service): RedirectResponse
    {
        Gate::authorize('create', Budget::class);

        $validated = $request->validate([
            'period_type' => ['required', 'in:monthly,yearly'],
            'period_key' => ['required', 'string', 'max:7'],
        ]);

        $periodType = BudgetPeriodType::from($validated['period_type']);
        $copied = $service->copyFromPreviousPeriod(
            periodType: $periodType,
            targetPeriodKey: $validated['period_key'],
            actor: $request->user(),
            ip: $request->ip(),
        );

        if ($copied === 0) {
            return back()->with('error', 'Tidak ada pagu baru untuk disalin dari periode sebelumnya.');
        }

        return back()->with('success', "Berhasil menyalin {$copied} pagu anggaran dari periode sebelumnya.");
    }

    public function destroy(Request $request, Budget $budget, BudgetService $service): RedirectResponse
    {
        Gate::authorize('delete', $budget);

        $service->delete($budget, $request->user(), $request->ip());

        return back()->with('success', 'Anggaran kategori berhasil dihapus.');
    }
}
