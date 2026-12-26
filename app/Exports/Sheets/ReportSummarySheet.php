<?php

namespace App\Exports\Sheets;

use App\Exports\SpreadsheetSanitizer;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportSummarySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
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
        return 'Ringkasan';
    }

    /**
     * @return array<int, array<int, int|string|null>>
     */
    public function array(): array
    {
        $cfg = $this->report['config'];
        $sum = $this->report['summary'];

        $rows = [
            [SpreadsheetSanitizer::cell((string) $this->report['school']['name'])],
            [SpreadsheetSanitizer::cell((string) $cfg['title'])],
            ['Periode', (string) $this->report['period_label'].' ('.$this->report['period'].')'],
            ['Cakupan Akun', SpreadsheetSanitizer::cell((string) $this->report['account_name'])],
            ['Template', SpreadsheetSanitizer::cell((string) $this->report['template']['name'])],
            ['Status Periode', $this->report['is_period_closed'] ? 'Tertutup (Terkunci)' : 'Terbuka'],
            [''],
            ['Ringkasan Kas', 'Nominal (Rp)'],
            ['Saldo Awal Periode', (int) $sum['opening_balance']],
            ['Total Kas Masuk', (int) $sum['total_in']],
            ['Total Kas Keluar', (int) $sum['total_out']],
            ['Saldo Akhir', (int) $sum['closing_balance']],
        ];

        if ((bool) ($cfg['show_account_recap'] ?? true)) {
            $rows[] = [''];
            $rows[] = ['Rekap per Akun', 'Tipe', 'Saldo Awal', 'Masuk', 'Keluar', 'Saldo Akhir'];
            foreach ($this->report['account_recap'] as $acc) {
                $rows[] = [
                    SpreadsheetSanitizer::cell((string) $acc['name']),
                    $acc['type'] === 'bank' ? 'Rekening' : 'Kas Tunai',
                    (int) $acc['opening_balance'],
                    (int) $acc['period_in'],
                    (int) $acc['period_out'],
                    (int) $acc['closing_balance'],
                ];
            }
        }

        if ((bool) ($cfg['show_category_recap'] ?? true)) {
            $rows[] = [''];
            $rows[] = ['Rekap per Kategori', 'Jenis', 'Jumlah Transaksi', 'Total Nominal'];
            foreach ($this->report['category_recap'] as $cat) {
                $rows[] = [
                    SpreadsheetSanitizer::cell((string) $cat['category_name']),
                    $cat['type'] === 'in' ? 'Kas Masuk' : 'Kas Keluar',
                    (int) $cat['count'],
                    (int) $cat['total'],
                ];
            }
        }

        if ((bool) ($cfg['show_fund_source_recap'] ?? true)) {
            $rows[] = [''];
            $rows[] = ['Rekap Arus per Sumber Dana (BR-10)', 'Jumlah Transaksi', 'Arus Masuk', 'Arus Keluar', 'Selisih Periode'];
            foreach ($this->report['fund_source_recap'] as $src) {
                $rows[] = [
                    SpreadsheetSanitizer::cell((string) $src['fund_source_name']),
                    (int) $src['count'],
                    (int) $src['total_in'],
                    (int) $src['total_out'],
                    (int) $src['net_flow'],
                ];
            }
            $rows[] = ['Catatan BR-10: Rekap per sumber dana hanya memuat arus masuk dan keluar periode (tanpa saldo berjalan terpisah).'];
        }

        $rows[] = [''];
        $rows[] = [
            SpreadsheetSanitizer::cell(str_replace("\n", ' ', (string) $this->report['signers']['left_label'])),
            '',
            SpreadsheetSanitizer::cell(str_replace("\n", ' ', (string) $this->report['signers']['right_label'])),
        ];
        $rows[] = [
            SpreadsheetSanitizer::cell((string) $this->report['signers']['left_name']),
            '',
            SpreadsheetSanitizer::cell((string) $this->report['signers']['right_name']),
        ];

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'C' => self::RUPIAH_FORMAT,
            'D' => self::RUPIAH_FORMAT,
            'E' => self::RUPIAH_FORMAT,
            'F' => self::RUPIAH_FORMAT,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('B9:B12')->getNumberFormat()->setFormatCode(self::RUPIAH_FORMAT);

        return [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            2 => ['font' => ['bold' => true, 'size' => 11]],
            8 => ['font' => ['bold' => true]],
            12 => ['font' => ['bold' => true]],
        ];
    }
}
