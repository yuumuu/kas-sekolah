<?php

namespace App\Exports\Sheets;

use App\Exports\SpreadsheetSanitizer;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportTransactionsSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
{
    private const RUPIAH_FORMAT = '"Rp"#,##0;-"Rp"#,##0;"Rp"0';

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(
        private readonly array $report,
    ) {}

    public function title(): string
    {
        return 'Rincian Transaksi';
    }

    /**
     * @return array<int, array<int, int|string|null>>
     */
    public function array(): array
    {
        $cfg = $this->report['config'];
        $sum = $this->report['summary'];

        $rows = [
            ['Tanggal', 'No. Bukti', 'Uraian', 'Penerima/Toko', 'Kategori', 'Sumber Dana', 'Akun', 'Status', 'Kas Masuk', 'Kas Keluar', 'Saldo Berjalan'],
        ];

        if ((bool) ($cfg['show_opening_balance'] ?? true)) {
            $rows[] = [
                $this->report['period'].'-01',
                'SALDO AWAL',
                'Saldo awal periode '.$this->report['period_label'],
                '',
                '',
                '',
                (string) $this->report['account_name'] !== '' ? SpreadsheetSanitizer::cell((string) $this->report['account_name']) : '',
                'aktif',
                0,
                0,
                (int) $sum['opening_balance'],
            ];
        }

        foreach ($this->report['transactions'] as $trx) {
            $rows[] = [
                (string) $trx['trx_date'],
                SpreadsheetSanitizer::cell((string) ($trx['reference_no'] ?: '#'.$trx['id'])),
                SpreadsheetSanitizer::cell((string) $trx['description']),
                SpreadsheetSanitizer::cell((string) ($trx['counterparty'] ?? '')),
                SpreadsheetSanitizer::cell((string) ($trx['category']['name'] ?? '')),
                SpreadsheetSanitizer::cell((string) ($trx['fund_source']['name'] ?? '')),
                SpreadsheetSanitizer::cell((string) ($trx['account']['name'] ?? '')),
                $trx['status'] === 'void'
                    ? SpreadsheetSanitizer::cell('batal ('.$trx['void_reason'].')')
                    : 'aktif',
                $trx['type'] === 'in' ? (int) $trx['amount'] : 0,
                $trx['type'] === 'out' ? (int) $trx['amount'] : 0,
                $trx['running_balance'] !== null ? (int) $trx['running_balance'] : null,
            ];
        }

        $rows[] = [
            '',
            '',
            'Total Periode & Saldo Akhir',
            '',
            '',
            '',
            '',
            '',
            (int) $sum['total_in'],
            (int) $sum['total_out'],
            (int) $sum['closing_balance'],
        ];

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'I' => self::RUPIAH_FORMAT,
            'J' => self::RUPIAH_FORMAT,
            'K' => self::RUPIAH_FORMAT,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->array());

        return [
            1 => ['font' => ['bold' => true]],
            $lastRow => ['font' => ['bold' => true]],
        ];
    }
}
