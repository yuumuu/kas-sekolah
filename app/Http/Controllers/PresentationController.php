<?php

namespace App\Http\Controllers;

use App\Enums\BudgetPeriodType;
use App\Enums\OcrScanStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\FundSource;
use App\Models\OcrScan;
use App\Models\SchoolProfile;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\LedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Slide presentasi interaktif kondisi dan kapabilitas sistem Buku Kas Sekolah.
 */
class PresentationController extends Controller
{
    public function index(Request $request, LedgerService $ledgerService, BudgetService $budgetService): Response
    {
        $period = $ledgerService->resolvePeriod($request->query('period'));
        $periodLabel = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01', 'Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('F Y');

        $profile = Schema::hasTable('school_profiles') ? SchoolProfile::query()->first() : null;
        $setting = Schema::hasTable('app_settings') ? AppSetting::query()->first() : null;

        $financial = $ledgerService->getDashboardSummary($period, null);
        $budget = $budgetService->getSummary(BudgetPeriodType::Monthly, $period);

        $activeUsers = User::query()->where('is_active', true)->get(['role']);
        $roleCounts = [
            'admin' => $activeUsers->where('role', UserRole::Admin)->count(),
            'bendahara' => $activeUsers->where('role', UserRole::Bendahara)->count(),
            'pembaca' => $activeUsers->where('role', UserRole::Pembaca)->count(),
        ];

        $totalTransactions = Transaction::query()
            ->where('status', TransactionStatus::Posted->value)
            ->count();
        $totalAttachments = Attachment::query()->count();
        $confirmedScans = Schema::hasTable('ocr_scans')
            ? OcrScan::query()->where('status', OcrScanStatus::Confirmed->value)->count()
            : 0;
        $activeAccountsCount = Account::query()->where('is_active', true)->count();
        $activeFundSourcesCount = FundSource::query()->where('is_active', true)->count();

        return Inertia::render('presentation/Index', [
            'school' => [
                'name' => $profile?->name ?? $setting?->system_name ?? 'Buku Kas Sekolah',
                'address' => $profile?->address ?? '',
                'logo_url' => $profile?->logo_path ? '/storage/'.$profile->logo_path : null,
                'treasurer_name' => $profile?->treasurer_name ?? '',
                'principal_name' => $profile?->principal_name ?? '',
            ],
            'period' => $period,
            'period_label' => $periodLabel,
            'financial' => $financial,
            'budget' => $budget,
            'metrics' => [
                'total_transactions' => $totalTransactions,
                'total_attachments' => $totalAttachments,
                'confirmed_ocr_scans' => $confirmedScans,
                'active_accounts_count' => $activeAccountsCount,
                'active_fund_sources_count' => $activeFundSourcesCount,
                'roles' => $roleCounts,
                'ocr_enabled' => (bool) ($setting?->ocr_enabled ?? false),
                'receipt_required_threshold' => (int) ($setting?->receipt_required_threshold ?? 100000),
            ],
        ]);
    }
}
