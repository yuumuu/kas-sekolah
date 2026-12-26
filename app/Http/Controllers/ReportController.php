<?php

namespace App\Http\Controllers;

use App\Exports\MonthlyReportExport;
use App\Models\Account;
use App\Models\ReportTemplate;
use App\Services\LedgerService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * FR-RPT-01..07, BR-10, BR-11: Laporan bulanan web, cetak, PDF (DomPDF), dan Excel (4.x).
 */
class ReportController extends Controller
{
    public function monthly(Request $request, LedgerService $ledgerService, ReportService $reportService): Response
    {
        $period = $ledgerService->resolvePeriod($request->query('period'));
        $accountId = $this->resolveOptionalId($request->query('account_id'));
        if ($accountId !== null && ! Account::query()->whereKey($accountId)->exists()) {
            $accountId = null;
        }

        $templateId = $this->resolveOptionalId($request->query('template_id'));
        if ($templateId !== null && ! ReportTemplate::query()->whereKey($templateId)->exists()) {
            $templateId = null;
        }

        $report = $reportService->buildMonthlyReport($period, $accountId, $templateId);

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

        $templates = ReportTemplate::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'is_default']);

        return Inertia::render('reports/Monthly', [
            'report' => $report,
            'accounts' => $accounts,
            'templates' => $templates,
            'filters' => [
                'period' => $period,
                'account_id' => $accountId,
                'template_id' => $report['template']['id'],
            ],
        ]);
    }

    public function export(Request $request, LedgerService $ledgerService, ReportService $reportService): SymfonyResponse
    {
        $validated = $request->validate([
            'format' => ['required', 'in:pdf,excel'],
            'period' => ['nullable', 'string'],
            'account_id' => ['nullable', 'integer'],
            'template_id' => ['nullable', 'integer'],
            'orientation' => ['nullable', 'in:landscape,portrait'],
        ]);

        $period = $ledgerService->resolvePeriod($validated['period'] ?? null);
        $accountId = isset($validated['account_id']) && (int) $validated['account_id'] > 0
            ? (int) $validated['account_id']
            : null;
        $templateId = isset($validated['template_id']) && (int) $validated['template_id'] > 0
            ? (int) $validated['template_id']
            : null;

        $isPdf = $validated['format'] === 'pdf';
        $report = $reportService->buildMonthlyReport($period, $accountId, $templateId, $isPdf);
        $suffix = $accountId !== null ? "-akun-{$accountId}" : '-semua-akun';

        if ($isPdf) {
            $orientation = in_array($validated['orientation'] ?? null, ['landscape', 'portrait'], true)
                ? (string) $validated['orientation']
                : 'landscape';
            $filename = "laporan-kas-{$report['period']}{$suffix}.pdf";

            $pdf = Pdf::loadView('reports.monthly-pdf', [
                'report' => $report,
                'orientation' => $orientation,
            ])
                ->setPaper('a4', $orientation)
                ->setOption('isPhpEnabled', false)
                ->setOption('isRemoteEnabled', false)
                ->setWarnings(false);

            $cfg = $report['config'];
            $showFooter = ! array_key_exists('show_footer', $cfg) || ! empty($cfg['show_footer']);
            $showPageNumbers = ! array_key_exists('show_page_numbers', $cfg) || ! empty($cfg['show_page_numbers']);

            if ($showFooter && $showPageNumbers) {
                $dompdf = $pdf->getDomPDF();
                $dompdf->render();
                $canvas = $dompdf->getCanvas();
                $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
                $size = 7;
                $text = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';
                $w = $canvas->get_width();
                $h = $canvas->get_height();
                $pos = (string) ($cfg['page_number_position'] ?? 'right');
                $textWidth = $dompdf->getFontMetrics()->getTextWidth('Halaman 99 dari 99', $font, $size);
                $x = match ($pos) {
                    'left' => 24.0,
                    'center' => ($w - $textWidth) / 2,
                    default => $w - $textWidth - 24.0,
                };
                $canvas->page_text($x, $h - 24, $text, $font, $size, [0.4, 0.44, 0.52]);

                return response($dompdf->output(), 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, no-store, max-age=0',
                ]);
            }

            return $pdf->download($filename);
        }

        $filename = "laporan-kas-{$report['period']}{$suffix}.xlsx";

        return Excel::download(new MonthlyReportExport($report), $filename);
    }

    private function resolveOptionalId(mixed $raw): ?int
    {
        return is_numeric($raw) && (int) $raw > 0 ? (int) $raw : null;
    }
}
