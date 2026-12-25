<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Attachment;
use App\Models\ReportTemplate;
use App\Models\SchoolProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * FR-RPT-01..07, BR-10, BR-11: Penyusun data laporan bulanan tunggal untuk Web, Cetak, PDF, dan Excel.
 * Seluruh angka berasal dari LedgerService sehingga dijamin identik di semua keluaran.
 */
class ReportService
{
    public function __construct(
        private readonly LedgerService $ledgerService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildMonthlyReport(string $period, ?int $accountId = null, ?int $templateId = null, bool $includeImageDataUri = false): array
    {
        $resolvedPeriod = $this->ledgerService->resolvePeriod($period);
        $ledger = $this->ledgerService->getLedger($resolvedPeriod, $accountId);

        $accountName = 'Semua Akun (Gabungan)';
        if ($accountId !== null) {
            $selectedAccount = Account::query()->find($accountId);
            if ($selectedAccount !== null) {
                $accountName = $selectedAccount->name;
            }
        }

        $template = null;
        if ($templateId !== null) {
            $template = ReportTemplate::query()->find($templateId);
        }
        if ($template === null) {
            $template = ReportTemplate::query()->where('is_default', true)->first()
                ?? ReportTemplate::query()->first();
        }

        $config = array_merge(
            ReportTemplateService::defaultConfig(),
            is_array($template?->config) ? $template->config : [],
        );

        $schoolProfile = SchoolProfile::query()->first();
        $logoDataUri = $this->resolveLogoDataUri($schoolProfile?->logo_path);

        $allRows = $ledger['rows'];
        $postedRows = array_values(array_filter(
            $allRows,
            fn (array $row): bool => $row['status'] === TransactionStatus::Posted->value,
        ));

        // BR-11: Template hanya mengatur visibilitas baris void; angka total tetap tanpa void (BR-02).
        $visibleTransactions = $config['show_void_transactions'] ? $allRows : $postedRows;

        // Pada laporan gabungan ($accountId === null), transfer antar akun tidak dimasukkan ke rekap arus kas (A2).
        $recapRows = $accountId === null
            ? array_values(array_filter($postedRows, fn (array $row): bool => empty($row['is_transfer'])))
            : $postedRows;

        $categoryRecap = $this->buildCategoryRecap($recapRows);
        $accountRecap = $this->ledgerService->getAccountBalancesForPeriod($resolvedPeriod);
        if ($accountId !== null) {
            $accountRecap = array_values(array_filter(
                $accountRecap,
                fn (array $acc): bool => $acc['id'] === $accountId,
            ));
        }

        // BR-10: Rekap per sumber dana hanya memuat arus masuk dan keluar periode (tanpa saldo berjalan terpisah).
        $fundSourceRecap = $this->buildFundSourceRecap($recapRows);
        $attachmentList = $this->buildAttachmentList($postedRows);
        $attachmentImages = ! empty($config['show_attachment_images'])
            ? $this->buildAttachmentImages($postedRows, $includeImageDataUri)
            : [];

        $periodLabel = CarbonImmutable::createFromFormat('Y-m-d', $resolvedPeriod.'-01', 'Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('F Y');

        $leftName = trim((string) ($config['left_signer_name'] ?? ''));
        $rightName = trim((string) ($config['right_signer_name'] ?? ''));

        return [
            'period' => $resolvedPeriod,
            'period_label' => $periodLabel,
            'account_id' => $accountId,
            'account_name' => $accountName,
            'is_period_closed' => $ledger['is_period_closed'],
            'generated_at' => CarbonImmutable::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB',
            'school' => [
                'name' => $schoolProfile?->name ?? config('app.name', 'Buku Kas Sekolah'),
                'address' => $schoolProfile?->address ?? '',
                'logo_path' => $schoolProfile?->logo_path,
                'logo_url' => $schoolProfile?->logo_path ? Storage::disk('public')->url($schoolProfile->logo_path) : null,
                'logo_data_uri' => $logoDataUri,
                'treasurer_name' => $schoolProfile?->treasurer_name ?? '',
                'principal_name' => $schoolProfile?->principal_name ?? '',
            ],
            'template' => [
                'id' => $template?->id,
                'name' => $template?->name ?? 'Template Standar Sekolah',
                'is_default' => (bool) ($template?->is_default ?? true),
            ],
            'config' => $config,
            'summary' => [
                'opening_balance' => $ledger['opening_balance'],
                'total_in' => $ledger['total_in'],
                'total_out' => $ledger['total_out'],
                'closing_balance' => $ledger['closing_balance'],
                'posted_count' => $ledger['posted_count'],
                'void_count' => $ledger['void_count'],
            ],
            'transactions' => $visibleTransactions,
            'category_recap' => $categoryRecap,
            'account_recap' => $accountRecap,
            'fund_source_recap' => $fundSourceRecap,
            'attachment_list' => $attachmentList,
            'attachment_images' => $attachmentImages,
            'signers' => [
                'left_label' => (string) ($config['left_signer_label'] ?? "Mengetahui,\nKepala Sekolah"),
                'left_name' => $leftName !== '' ? $leftName : (string) ($schoolProfile?->principal_name ?? ''),
                'right_label' => (string) ($config['right_signer_label'] ?? 'Bendahara Sekolah'),
                'right_name' => $rightName !== '' ? $rightName : (string) ($schoolProfile?->treasurer_name ?? ''),
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $postedRows
     * @return array<int, array{category_id: int|null, category_name: string, type: string, count: int, total: int}>
     */
    private function buildCategoryRecap(array $postedRows): array
    {
        $buckets = [];
        foreach ($postedRows as $row) {
            $categoryId = $row['category']['id'] ?? null;
            $categoryName = (string) ($row['category']['name'] ?? 'Tanpa Kategori');
            $type = (string) $row['type'];
            $key = "{$type}:".($categoryId ?? 'none');

            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'category_id' => $categoryId,
                    'category_name' => $categoryName,
                    'type' => $type,
                    'count' => 0,
                    'total' => 0,
                ];
            }

            $buckets[$key]['count']++;
            $buckets[$key]['total'] += (int) $row['amount'];
        }

        $items = array_values($buckets);
        usort($items, function (array $a, array $b): int {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === TransactionType::In->value ? -1 : 1;
            }

            return $b['total'] <=> $a['total'];
        });

        return $items;
    }

    /**
     * BR-10: Hanya arus masuk dan keluar periode (tanpa saldo berjalan terpisah per sumber dana).
     *
     * @param  array<int, array<string, mixed>>  $postedRows
     * @return array<int, array{fund_source_id: int|null, fund_source_name: string, count: int, total_in: int, total_out: int, net_flow: int}>
     */
    private function buildFundSourceRecap(array $postedRows): array
    {
        $buckets = [];
        foreach ($postedRows as $row) {
            $sourceId = $row['fund_source']['id'] ?? null;
            $sourceName = (string) ($row['fund_source']['name'] ?? 'Tanpa Sumber Dana');
            $key = (string) ($sourceId ?? 'none');

            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'fund_source_id' => $sourceId,
                    'fund_source_name' => $sourceName,
                    'count' => 0,
                    'total_in' => 0,
                    'total_out' => 0,
                    'net_flow' => 0,
                ];
            }

            $buckets[$key]['count']++;
            if ($row['type'] === TransactionType::In->value) {
                $buckets[$key]['total_in'] += (int) $row['amount'];
            } else {
                $buckets[$key]['total_out'] += (int) $row['amount'];
            }
            $buckets[$key]['net_flow'] = $buckets[$key]['total_in'] - $buckets[$key]['total_out'];
        }

        $items = array_values($buckets);
        usort($items, fn (array $a, array $b): int => strcmp($a['fund_source_name'], $b['fund_source_name']));

        return $items;
    }

    /**
     * FR-RPT-06: Daftar nomor bukti & lampiran (1 query tanpa N+1).
     *
     * @param  array<int, array<string, mixed>>  $postedRows
     * @return array<int, array<string, mixed>>
     */
    private function buildAttachmentList(array $postedRows): array
    {
        if ($postedRows === []) {
            return [];
        }

        $trxIds = array_column($postedRows, 'id');
        $attachmentsByTrx = Attachment::query()
            ->whereIn('transaction_id', $trxIds)
            ->orderBy('transaction_id')
            ->orderBy('sort_order')
            ->get(['id', 'transaction_id', 'original_name', 'mime', 'size'])
            ->groupBy('transaction_id');

        $list = [];
        foreach ($postedRows as $row) {
            $trxId = (int) $row['id'];
            $files = $attachmentsByTrx->get($trxId);
            $hasRef = trim((string) ($row['reference_no'] ?? '')) !== '';

            if (($files === null || $files->isEmpty()) && ! $hasRef) {
                continue;
            }

            $list[] = [
                'transaction_id' => $trxId,
                'reference_no' => $row['reference_no'] ?: "#{$trxId}",
                'trx_date' => $row['trx_date'],
                'type' => $row['type'],
                'description' => $row['description'],
                'amount' => (int) $row['amount'],
                'files' => $files ? $files->map(fn (Attachment $att) => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'mime' => $att->mime,
                ])->values()->all() : [],
            ];
        }

        return $list;
    }

    /**
     * Daftar gambar bukti untuk halaman lampiran foto pada pratinjau cetak & PDF.
     *
     * @param  array<int, array<string, mixed>>  $postedRows
     * @return array<int, array<string, mixed>>
     */
    private function buildAttachmentImages(array $postedRows, bool $includeDataUri): array
    {
        if ($postedRows === []) {
            return [];
        }

        $rowMap = [];
        foreach ($postedRows as $row) {
            $rowMap[(int) $row['id']] = $row;
        }

        $attachments = Attachment::query()
            ->whereIn('transaction_id', array_keys($rowMap))
            ->where('mime', 'like', 'image/%')
            ->orderBy('transaction_id')
            ->orderBy('sort_order')
            ->get(['id', 'transaction_id', 'disk', 'path', 'original_name', 'mime']);

        $images = [];
        foreach ($attachments as $att) {
            $row = $rowMap[$att->transaction_id] ?? null;
            if ($row === null) {
                continue;
            }

            $dataUri = null;
            if ($includeDataUri) {
                $dataUri = $this->encodeAttachmentAsPdfDataUri($att->disk, $att->path);
                if ($dataUri === null) {
                    continue;
                }
            }

            $images[] = [
                'id' => $att->id,
                'transaction_id' => $att->transaction_id,
                'reference_no' => $row['reference_no'] ?: "#{$att->transaction_id}",
                'trx_date' => $row['trx_date'],
                'description' => $row['description'],
                'amount' => (int) $row['amount'],
                'original_name' => $att->original_name,
                'url' => route('attachments.show', ['attachment' => $att->id]),
                'data_uri' => $dataUri,
            ];
        }

        return $images;
    }

    private function encodeAttachmentAsPdfDataUri(string $diskName, string $path): ?string
    {
        $disk = Storage::disk($diskName);
        if (! $disk->exists($path)) {
            return null;
        }

        $binary = $disk->get($path);
        if ($binary === null || $binary === '') {
            return null;
        }

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($binary);
            if ($src !== false) {
                $width = imagesx($src);
                $height = imagesy($src);
                $maxWidth = 900;

                if ($width > $maxWidth && $height > 0) {
                    $newHeight = (int) round(($height / $width) * $maxWidth);
                    $resized = imagecreatetruecolor($maxWidth, $newHeight);
                    $white = imagecolorallocate($resized, 255, 255, 255);
                    imagefill($resized, 0, 0, $white);
                    imagecopyresampled($resized, $src, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
                    imagedestroy($src);
                    $src = $resized;
                }

                ob_start();
                imagejpeg($src, null, 78);
                $jpeg = (string) ob_get_clean();
                imagedestroy($src);

                if ($jpeg !== '') {
                    return 'data:image/jpeg;base64,'.base64_encode($jpeg);
                }
            }
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->buffer($binary);
        if (! str_starts_with($mime, 'image/')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($binary);
    }

    private function resolveLogoDataUri(?string $logoPath): ?string
    {
        if ($logoPath === null || $logoPath === '') {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($logoPath)) {
            return null;
        }

        $binary = $disk->get($logoPath);
        if ($binary === null || $binary === '') {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->buffer($binary);
        if (! str_starts_with($mime, 'image/')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($binary);
    }
}
