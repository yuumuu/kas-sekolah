<?php

namespace App\Console\Commands;

use App\Enums\OcrScanStatus;
use App\Models\AppSetting;
use App\Models\OcrScan;
use App\Services\AttachmentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * FR-OCR-14: Bersihkan draf scan OCR yang tidak dikonfirmasi melewati masa retensi beserta berkas fisiknya.
 */
class PruneOcrDraftsCommand extends Command
{
    protected $signature = 'ocr:prune-drafts
        {--days= : Override masa retensi dalam hari}
        {--dry-run : Simulasi tanpa menghapus data atau berkas}';

    protected $description = 'Bersihkan draf scan OCR yang tidak dikonfirmasi melewati masa retensi beserta berkas fisiknya (FR-OCR-14)';

    public function handle(AttachmentService $attachmentService): int
    {
        $daysOption = $this->option('days');
        if ($daysOption !== null && $daysOption !== '') {
            if (! is_numeric($daysOption) || (int) $daysOption < 1) {
                $this->error('Opsi --days harus berupa bilangan bulat minimal 1.');

                return self::INVALID;
            }
            $retentionDays = (int) $daysOption;
        } else {
            $retentionDays = max(1, (int) (AppSetting::query()->first()?->ocr_draft_retention_days ?? 14));
        }

        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($retentionDays);

        $pruneableStatuses = [
            OcrScanStatus::Uploaded->value,
            OcrScanStatus::Queued->value,
            OcrScanStatus::Processing->value,
            OcrScanStatus::NeedsReview->value,
            OcrScanStatus::Failed->value,
            OcrScanStatus::Discarded->value,
        ];

        $deletedScans = 0;
        $deletedFiles = 0;

        OcrScan::query()
            ->whereNull('confirmed_transaction_id')
            ->whereIn('status', $pruneableStatuses)
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($scans) use ($dryRun, $attachmentService, &$deletedScans, &$deletedFiles): void {
                foreach ($scans as $scan) {
                    if ($dryRun) {
                        $deletedFiles += $scan->attachments()->whereNull('transaction_id')->count();
                        $deletedScans++;

                        continue;
                    }

                    $deletedFiles += $attachmentService->deleteUnlinkedScanAttachments($scan);
                    $scan->delete();
                    $deletedScans++;
                }
            });

        $prefix = $dryRun ? '[DRY RUN] ' : '';
        $this->info("{$prefix}Retensi {$retentionDays} hari (sebelum {$cutoff->toDateTimeString()}): {$deletedScans} draf scan dan {$deletedFiles} berkas fisik dibersihkan.");

        Log::info('ocr.drafts.pruned', [
            'dry_run' => $dryRun,
            'retention_days' => $retentionDays,
            'deleted_scans' => $deletedScans,
            'deleted_files' => $deletedFiles,
        ]);

        return self::SUCCESS;
    }
}
