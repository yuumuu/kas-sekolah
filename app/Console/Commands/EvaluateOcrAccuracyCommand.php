<?php

namespace App\Console\Commands;

use App\Enums\OcrScanStatus;
use App\Enums\ReceiptType;
use App\Models\OcrScan;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * FR-OCR-17 & PRD Bagian 4: Evaluasi akurasi OCR (nilai OCR vs nilai final dari tabel ocr_corrections)
 * per jenis kuitansi, keluaran ringkasan terminal dan opsional CSV.
 */
class EvaluateOcrAccuracyCommand extends Command
{
    protected $signature = 'ocr:evaluate
        {--from= : Tanggal mulai filter created_at (YYYY-MM-DD)}
        {--to= : Tanggal akhir filter created_at (YYYY-MM-DD)}
        {--receipt-type= : Filter jenis kuitansi (struk, nota_cetak, tulis_tangan, bukti_transfer, lainnya)}
        {--csv= : Jalur berkas keluaran CSV}';

    protected $description = 'Evaluasi akurasi OCR (total, tanggal, vendor, p95 waktu proses) per jenis kuitansi (FR-OCR-17)';

    /**
     * @var array<int, string>
     */
    private const PRINTED_TYPES = ['struk', 'nota_cetak', 'bukti_transfer'];

    public function handle(): int
    {
        $from = $this->option('from');
        $to = $this->option('to');
        $receiptTypeFilter = $this->option('receipt-type');
        $csvPath = $this->option('csv');

        if ($receiptTypeFilter !== null && $receiptTypeFilter !== '' && ReceiptType::tryFrom((string) $receiptTypeFilter) === null) {
            $this->error("Nilai --receipt-type tidak valid: {$receiptTypeFilter}");

            return self::INVALID;
        }

        $query = OcrScan::query()
            ->with('corrections')
            ->where('status', OcrScanStatus::Confirmed->value)
            ->whereNotNull('engine')
            ->where('engine', '!=', 'manual')
            ->whereHas('corrections');

        if (is_string($from) && $from !== '') {
            $query->whereDate('created_at', '>=', $from);
        }

        if (is_string($to) && $to !== '') {
            $query->whereDate('created_at', '<=', $to);
        }

        if (is_string($receiptTypeFilter) && $receiptTypeFilter !== '') {
            $query->where('receipt_type', $receiptTypeFilter);
        }

        $scans = $query->orderBy('id')->get();

        if ($scans->isEmpty()) {
            $this->warn('Belum ada data scan OCR terkonfirmasi dengan catatan koreksi yang sesuai filter.');

            if (is_string($csvPath) && $csvPath !== '') {
                $this->writeCsv($csvPath, []);
                $this->info("Berkas CSV kosong ditulis ke: {$csvPath}");
            }

            return self::SUCCESS;
        }

        $grouped = $scans->groupBy(fn (OcrScan $scan): string => $scan->receipt_type?->value ?? 'tidak_diketahui');
        $rows = [];

        foreach ($grouped as $type => $groupScans) {
            $rows[] = $this->computeMetrics((string) $type, $groupScans);
        }

        $printedScans = $scans->filter(
            fn (OcrScan $scan): bool => in_array($scan->receipt_type?->value ?? '', self::PRINTED_TYPES, true),
        );
        $printedMetrics = $printedScans->isNotEmpty()
            ? $this->computeMetrics('ringkasan_cetak', $printedScans)
            : null;
        if ($printedMetrics !== null) {
            $rows[] = $printedMetrics;
        }

        $overallMetrics = $this->computeMetrics('semua_jenis', $scans);
        $rows[] = $overallMetrics;

        $this->table(
            [
                'Jenis Kuitansi',
                'Scan',
                'Total Exact',
                'Tanggal Exact',
                'Toko Exact',
                'Kemiripan Toko',
                'Avg ms',
                'P95 ms',
            ],
            array_map(fn (array $row): array => [
                $row['receipt_type'],
                $row['scans_count'],
                "{$row['total_exact_matches']}/{$row['scans_count']} ({$row['total_exact_pct']}%)",
                "{$row['date_exact_matches']}/{$row['scans_count']} ({$row['date_exact_pct']}%)",
                "{$row['vendor_exact_matches']}/{$row['scans_count']} ({$row['vendor_exact_pct']}%)",
                "{$row['vendor_avg_similarity_pct']}%",
                $row['avg_processing_ms'],
                $row['p95_processing_ms'],
            ], $rows),
        );

        if ($printedMetrics !== null) {
            $passesTotal = $printedMetrics['total_exact_pct'] >= 85.0;
            $passesDate = $printedMetrics['date_exact_pct'] >= 85.0;
            $statusLabel = ($passesTotal && $passesDate) ? 'MEMENUHI TARGET' : 'BELUM MEMENUHI TARGET';
            $this->line("KPI Kuitansi Cetak (PRD ≥ 85% total & tanggal): {$statusLabel} (total {$printedMetrics['total_exact_pct']}%, tanggal {$printedMetrics['date_exact_pct']}%).");
            $this->line('Catatan: kuitansi tulis_tangan dilaporkan terpisah tanpa ambang rilis.');
        }

        if (is_string($csvPath) && $csvPath !== '') {
            $this->writeCsv($csvPath, $rows);
            $this->info("Ringkasan evaluasi CSV berhasil disimpan ke: {$csvPath}");
        }

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, OcrScan>  $scans
     * @return array{
     *     receipt_type: string,
     *     scans_count: int,
     *     total_exact_matches: int,
     *     total_exact_pct: float,
     *     date_exact_matches: int,
     *     date_exact_pct: float,
     *     vendor_exact_matches: int,
     *     vendor_exact_pct: float,
     *     vendor_avg_similarity_pct: float,
     *     avg_processing_ms: int,
     *     p95_processing_ms: int
     * }
     */
    private function computeMetrics(string $type, Collection $scans): array
    {
        $count = $scans->count();
        $totalMatches = 0;
        $dateMatches = 0;
        $vendorMatches = 0;
        $vendorSimilaritySum = 0.0;
        $durations = [];

        foreach ($scans as $scan) {
            $byField = $scan->corrections->keyBy('field');

            $totalCorr = $byField->get('total');
            if ($totalCorr !== null && $this->normalizeComparable((string) ($totalCorr->ocr_value ?? '')) === $this->normalizeComparable((string) ($totalCorr->final_value ?? ''))) {
                $totalMatches++;
            }

            $dateCorr = $byField->get('date');
            if ($dateCorr !== null && trim((string) ($dateCorr->ocr_value ?? '')) === trim((string) ($dateCorr->final_value ?? ''))) {
                $dateMatches++;
            }

            $vendorCorr = $byField->get('vendor');
            $ocrVendor = mb_strtolower(trim((string) ($vendorCorr?->ocr_value ?? '')));
            $finalVendor = mb_strtolower(trim((string) ($vendorCorr?->final_value ?? '')));

            if ($ocrVendor === $finalVendor) {
                $vendorMatches++;
                $vendorSimilaritySum += 100.0;
            } elseif ($ocrVendor === '' || $finalVendor === '') {
                $vendorSimilaritySum += 0.0;
            } else {
                $pct = 0.0;
                similar_text($ocrVendor, $finalVendor, $pct);
                $vendorSimilaritySum += $pct;
            }

            if ($scan->processing_ms !== null) {
                $durations[] = (int) $scan->processing_ms;
            }
        }

        sort($durations);
        $durationCount = count($durations);
        $avgMs = $durationCount > 0 ? (int) round(array_sum($durations) / $durationCount) : 0;
        $p95Index = $durationCount > 0 ? (int) max(0, ceil(0.95 * $durationCount) - 1) : 0;
        $p95Ms = $durationCount > 0 ? $durations[$p95Index] : 0;

        return [
            'receipt_type' => $type,
            'scans_count' => $count,
            'total_exact_matches' => $totalMatches,
            'total_exact_pct' => $this->percentage($totalMatches, $count),
            'date_exact_matches' => $dateMatches,
            'date_exact_pct' => $this->percentage($dateMatches, $count),
            'vendor_exact_matches' => $vendorMatches,
            'vendor_exact_pct' => $this->percentage($vendorMatches, $count),
            'vendor_avg_similarity_pct' => $count > 0 ? round($vendorSimilaritySum / $count, 2) : 0.0,
            'avg_processing_ms' => $avgMs,
            'p95_processing_ms' => $p95Ms,
        ];
    }

    private function normalizeComparable(string $value): string
    {
        return trim($value);
    }

    private function percentage(int $matches, int $total): float
    {
        if ($total === 0) {
            return 0.0;
        }

        return round(($matches / $total) * 100, 2);
    }

    /**
     * @param  array<int, array<string, int|float|string>>  $rows
     */
    private function writeCsv(string $path, array $rows): void
    {
        $directory = dirname($path);
        if ($directory !== '' && $directory !== '.' && ! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($path, 'wb');
        if ($handle === false) {
            $this->error("Gagal membuka berkas CSV untuk ditulis: {$path}");

            return;
        }

        $headers = [
            'receipt_type',
            'scans_count',
            'total_exact_matches',
            'total_exact_pct',
            'date_exact_matches',
            'date_exact_pct',
            'vendor_exact_matches',
            'vendor_exact_pct',
            'vendor_avg_similarity_pct',
            'avg_processing_ms',
            'p95_processing_ms',
        ];

        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (string $key) => $row[$key] ?? '', $headers));
        }

        fclose($handle);
    }
}
