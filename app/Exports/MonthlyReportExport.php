<?php

namespace App\Exports;

use App\Exports\Sheets\ReportAttachmentsSheet;
use App\Exports\Sheets\ReportSummarySheet;
use App\Exports\Sheets\ReportTransactionsSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * FR-RPT-05 & BR-11: Ekspor workbook Excel multi-sheet (Laravel Excel 4.x).
 * Seluruh angka berasal dari ReportService & LedgerService.
 */
class MonthlyReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(
        private readonly array $report,
    ) {}

    /**
     * @return array<string, Export>
     */
    public function sheets(): array
    {
        $sheets = [
            'ringkasan' => new ReportSummarySheet($this->report),
        ];

        if ((bool) ($this->report['config']['show_transactions'] ?? true)) {
            $sheets['transaksi'] = new ReportTransactionsSheet($this->report);
        }

        if ((bool) ($this->report['config']['show_attachment_list'] ?? true)) {
            $sheets['bukti'] = new ReportAttachmentsSheet($this->report);
        }

        return $sheets;
    }
}
