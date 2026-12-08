<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use App\Services\AccountingPeriodService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-AUD-01, FR-AUD-02 & BR-04: Pengelolaan tutup & buka kembali periode bulanan.
 */
class AccountingPeriodController extends Controller
{
    public function index(Request $request, AccountingPeriodService $service): Response
    {
        Gate::authorize('manage', AccountingPeriod::class);

        $currentYear = (int) CarbonImmutable::now('Asia/Jakarta')->format('Y');
        $rawYear = $request->query('year');
        $year = is_numeric($rawYear) && (int) $rawYear >= 2000 && (int) $rawYear <= 2100
            ? (int) $rawYear
            : $currentYear;

        return Inertia::render('settings/Periods', [
            'year' => $year,
            'periods' => $service->listYearPeriods($year),
        ]);
    }

    public function close(Request $request, AccountingPeriodService $service): RedirectResponse
    {
        Gate::authorize('manage', AccountingPeriod::class);

        $validated = $request->validate([
            'period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $service->close($validated['period'], $request->user(), $request->ip());

        return back()->with('success', "Periode {$validated['period']} berhasil ditutup.");
    }

    public function reopen(Request $request, AccountingPeriodService $service): RedirectResponse
    {
        Gate::authorize('manage', AccountingPeriod::class);

        $validated = $request->validate([
            'period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'reopen_reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reopen_reason.required' => 'Alasan pembukaan kembali periode wajib diisi (FR-AUD-02).',
            'reopen_reason.min' => 'Alasan pembukaan kembali minimal 3 karakter.',
        ]);

        $service->reopen($validated['period'], $validated['reopen_reason'], $request->user(), $request->ip());

        return back()->with('success', "Periode {$validated['period']} berhasil dibuka kembali.");
    }
}
