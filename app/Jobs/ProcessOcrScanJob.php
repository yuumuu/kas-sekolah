<?php

namespace App\Jobs;

use App\Enums\OcrScanStatus;
use App\Models\AppSetting;
use App\Models\OcrScan;
use App\Services\AppNotificationService;
use App\Services\Ocr\Exceptions\OcrProviderException;
use App\Services\Ocr\OcrNormalizer;
use App\Services\Ocr\OcrProviderManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * FR-OCR-03, FR-OCR-10, NFR-13: Job pemrosesan OCR (mendukung antrean database cron maupun dispatchSync).
 */
class ProcessOcrScanJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public readonly int $ocrScanId) {}

    public function handle(
        OcrProviderManager $providerManager,
        OcrNormalizer $normalizer,
        AppNotificationService $notificationService,
    ): void {
        $scan = OcrScan::query()->with('attachments')->find($this->ocrScanId);
        if ($scan === null || ($scan->status instanceof OcrScanStatus && $scan->status->isTerminal())) {
            return;
        }

        $startNs = hrtime(true);
        $scan->update([
            'status' => OcrScanStatus::Processing,
            'error' => null,
        ]);

        $paths = [];
        foreach ($scan->attachments as $attachment) {
            $disk = Storage::disk($attachment->disk);
            if ($disk->exists($attachment->path)) {
                $paths[] = $disk->path($attachment->path);
            }
        }

        if ($paths === []) {
            $elapsedMs = (int) round((hrtime(true) - $startNs) / 1_000_000);
            $scan->update([
                'status' => OcrScanStatus::Failed,
                'processing_ms' => $elapsedMs,
                'error' => 'Berkas foto kuitansi tidak ditemukan di penyimpanan privat. Silakan unggah ulang atau isi transaksi secara manual.',
            ]);

            Log::warning('ocr.scan.failed', [
                'scan_id' => $scan->id,
                'processing_ms' => $elapsedMs,
                'reason' => 'missing_attachments',
            ]);

            return;
        }

        $engineName = null;

        try {
            $provider = $providerManager->resolve();
            $engineName = $provider->engineName();

            $rawResult = $provider->extract($paths);
            $threshold = AppSetting::query()->first()?->effectiveOcrConfidenceThreshold() ?? (float) config('ocr.confidence_threshold', 0.75);
            $normalized = $normalizer->normalize(
                raw: $rawResult,
                confidenceThreshold: $threshold,
            );

            $elapsedMs = (int) round((hrtime(true) - $startNs) / 1_000_000);

            $scan->update([
                'status' => OcrScanStatus::NeedsReview,
                'engine' => $normalized->engine,
                'engine_version' => $normalized->engineVersion,
                'receipt_type' => $normalized->receiptType,
                'is_handwritten' => $normalized->isHandwritten,
                'raw_text' => $normalized->rawText,
                'result_json' => $normalized->toResultArray(),
                'confidence_json' => $normalized->confidence,
                'processing_ms' => $elapsedMs,
                'error' => null,
            ]);

            Log::info('ocr.scan.processed', [
                'scan_id' => $scan->id,
                'engine' => $normalized->engine,
                'engine_version' => $normalized->engineVersion,
                'receipt_type' => $normalized->receiptType?->value,
                'is_handwritten' => $normalized->isHandwritten,
                'processing_ms' => $elapsedMs,
                'low_confidence_fields' => $normalized->lowConfidenceFields,
            ]);

            if ($scan->user_id !== null) {
                $notificationService->notifyUser(
                    user: $scan->user_id,
                    type: 'ocr_completed',
                    severity: 'success',
                    title: "Pindai Kuitansi #{$scan->id} Siap Diperiksa",
                    message: 'Hasil ekstraksi OCR sudah siap diverifikasi sebelum dicatat ke Buku Kas.',
                    linkUrl: "/scans/{$scan->id}",
                    dedupeKey: "ocr:completed:{$scan->id}",
                );
            }
        } catch (Throwable $exception) {
            $elapsedMs = (int) round((hrtime(true) - $startNs) / 1_000_000);
            $friendlyMessage = $exception instanceof OcrProviderException
                ? $exception->getMessage()
                : 'Pemrosesan OCR gagal atau melampaui batas waktu. Anda tetap dapat mengisi transaksi secara manual dengan foto terlampir.';

            $scan->update([
                'status' => OcrScanStatus::Failed,
                'engine' => $engineName,
                'processing_ms' => $elapsedMs,
                'error' => $friendlyMessage,
            ]);

            Log::warning('ocr.scan.failed', [
                'scan_id' => $scan->id,
                'engine' => $engineName,
                'processing_ms' => $elapsedMs,
                'exception' => $exception::class,
                'message' => Str::limit($exception->getMessage(), 300),
            ]);

            if ($scan->user_id !== null) {
                $notificationService->notifyUser(
                    user: $scan->user_id,
                    type: 'ocr_failed',
                    severity: 'danger',
                    title: "Pindai Kuitansi #{$scan->id} Gagal Diproses",
                    message: Str::limit($friendlyMessage, 240),
                    linkUrl: "/scans/{$scan->id}",
                    dedupeKey: "ocr:failed:{$scan->id}",
                );
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        $scan = OcrScan::query()->find($this->ocrScanId);
        if ($scan !== null && $scan->isPending()) {
            $scan->update([
                'status' => OcrScanStatus::Failed,
                'error' => 'Pemrosesan OCR gagal atau melampaui batas waktu. Anda tetap dapat mengisi transaksi secara manual dengan foto terlampir.',
            ]);
        }

        Log::error('ocr.scan.job_failed', [
            'scan_id' => $this->ocrScanId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
