<?php

namespace App\Exports\Sheets;

use App\Exports\SpreadsheetSanitizer;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportAttachmentsSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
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
        return 'Daftar Bukti';
    }

    /**
     * @return array<int, array<int, int|string|null>>
     */
    public function array(): array
    {
        $rows = [
            ['No. Bukti', 'Tanggal', 'Jenis', 'Uraian', 'Nominal', 'Nama Berkas Lampiran'],
        ];

        foreach ($this->report['attachment_list'] as $item) {
            $fileNames = count($item['files']) > 0
                ? implode(', ', array_column($item['files'], 'original_name'))
                : 'Tanpa berkas';

            $rows[] = [
                SpreadsheetSanitizer::cell((string) $item['reference_no']),
                (string) $item['trx_date'],
                $item['type'] === 'in' ? 'Kas Masuk' : 'Kas Keluar',
                SpreadsheetSanitizer::cell((string) $item['description']),
                (int) $item['amount'],
                SpreadsheetSanitizer::cell($fileNames),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'E' => self::RUPIAH_FORMAT,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
