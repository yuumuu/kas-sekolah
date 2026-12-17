<?php

namespace App\Services;

use App\Enums\OcrScanStatus;
use App\Enums\ReceiptType;
use App\Enums\TransactionType;
use App\Jobs\ProcessOcrScanJob;
use App\Models\AppSetting;
use App\Models\OcrCorrection;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ocr\ManualOcrProvider;
use App\Services\Ocr\OcrNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-OCR-01, FR-OCR-03, FR-OCR-08, FR-OCR-09, FR-OCR-11, FR-OCR-15:
 * Layanan orkestrasi draf scan OCR mulai dari unggah multi-foto sampai konfirmasi menjadi transaksi.
 */
class OcrScanService
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
        private readonly TransactionService $transactionService,
        private readonly AuditService $auditService,
        private readonly ManualOcrProvider $manualProvider,
        private readonly OcrNormalizer $normalizer,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function createAndProcess(array $files, User $actor, ?string $ip = null): OcrScan
    {
        $setting = AppSetting::query()->firstOrFail();
        $maxPhotos = max(1, (int) $setting->max_scan_photos);

        if (count($files) < 1) {
            throw ValidationException::withMessages([
                'photos' => 'Unggah minimal 1 foto kuitansi untuk dipindai (FR-OCR-01).',
            ]);
        }

        if (count($files) > $maxPhotos) {
            throw ValidationException::withMessages([
                'photos' => "Jumlah foto maksimal {$maxPhotos} lembar per scan (FR-OCR-01).",
            ]);
        }

        // Validasi semua berkas sebelum membuat record scan atau mutasi DB.
        foreach ($files as $file) {
            $this->attachmentService->validateImageFile($file, $setting, 'photos');
        }

        $scan = DB::transaction(function () use ($files, $actor, $ip): OcrScan {
            $scan = OcrScan::query()->create([
                'user_id' => $actor->id,
                'status' => OcrScanStatus::Uploaded,
                'is_handwritten' => false,
            ]);

            $this->attachmentService->storeForOcrScan($scan, $files, $actor, $ip);

            $this->auditService->record(
                actor: $actor,
                entity: $scan,
                action: 'ocr_scan.created',
                newValues: [
                    'status' => OcrScanStatus::Uploaded->value,
                    'photos_count' => count($files),
                ],
                ip: $ip,
            );

            return $scan;
        });

        // FR-OCR-15: Saat ocr_enabled = false, jangan kirim ke antrean/API eksternal.
        if (! $setting->ocr_enabled) {
            $normalized = $this->normalizer->normalize(
                $this->manualProvider->extract([]),
                (float) config('ocr.confidence_threshold', 0.75),
            );

            $scan->update([
                'status' => OcrScanStatus::NeedsReview,
                'engine' => $normalized->engine,
                'engine_version' => $normalized->engineVersion,
                'receipt_type' => null,
                'is_handwritten' => false,
                'raw_text' => null,
                'result_json' => $normalized->toResultArray(),
                'confidence_json' => $normalized->confidence,
                'processing_ms' => 0,
                'error' => null,
            ]);

            return $scan->fresh(['attachments']);
        }

        $mode = mb_strtolower((string) config('ocr.execution_mode', 'queue'));
        if ($mode === 'sync') {
            ProcessOcrScanJob::dispatchSync($scan->id);
        } else {
            $scan->update(['status' => OcrScanStatus::Queued]);
            ProcessOcrScanJob::dispatch($scan->id);
        }

        return $scan->fresh(['attachments']);
    }

    /**
     * Cek peringatan duplikat (SHA-256 foto tersimpan + kombinasi tanggal/nominal/toko) dan kas negatif (BR-06).
     *
     * @param  array{
     *     trx_date?: string|null,
     *     account_id?: int|string|null,
     *     amount?: int|string|null,
     *     counterparty?: string|null
     * }  $payload
     * @return array{
     *     duplicates: array<int, array<string, mixed>>,
     *     cash_negative: array{is_negative: bool, policy: string, projected_balance: int, min_balance: int, message: string|null}
     * }
     */
    public function checkWarningsForScan(OcrScan $scan, array $payload): array
    {
        $hashes = $scan->attachments()->pluck('sha256')->all();

        return $this->transactionService->checkWarnings(
            payload: array_merge($payload, ['type' => TransactionType::Out->value]),
            files: [],
            excluding: null,
            existingHashes: $hashes,
        );
    }

    /**
     * FR-OCR-08, FR-OCR-09, FR-OCR-11: Konfirmasi draf menjadi transaksi pengeluaran aktif,
     * tautkan seluruh foto, catat koreksi OCR, dan tulis audit log dalam satu transaksi DB.
     *
     * @param  array{
     *     trx_date: string,
     *     account_id: int,
     *     category_id: int,
     *     fund_source_id: int,
     *     amount: int,
     *     description: string,
     *     counterparty?: string|null,
     *     reference_no?: string|null,
     *     receipt_type?: string|null,
     *     confirm_negative_cash?: bool
     * }  $data
     */
    public function confirm(OcrScan $scan, array $data, User $actor, ?string $ip = null): Transaction
    {
        return DB::transaction(function () use ($scan, $data, $actor, $ip): Transaction {
            $lockedScan = OcrScan::query()->whereKey($scan->id)->lockForUpdate()->firstOrFail();

            if (! $lockedScan->isReviewable()) {
                $message = $lockedScan->isConfirmed()
                    ? 'Draf scan OCR ini sudah pernah dikonfirmasi menjadi transaksi.'
                    : 'Draf scan OCR belum siap dikonfirmasi. Tunggu proses selesai atau unggah ulang.';

                throw ValidationException::withMessages([
                    'scan' => $message,
                ]);
            }

            if (isset($data['receipt_type']) && $data['receipt_type'] !== null && $data['receipt_type'] !== '') {
                $receiptType = ReceiptType::from((string) $data['receipt_type']);
                $lockedScan->receipt_type = $receiptType;
                $lockedScan->is_handwritten = $receiptType->isHandwritten();
                $lockedScan->save();
            }

            $transaction = $this->transactionService->createFromOcrScan($lockedScan, $data, $actor, $ip);

            $correctionsChangedCount = 0;

            // FR-OCR-11: Simpan perbandingan nilai OCR vs nilai final (hanya untuk hasil mesin OCR, bukan mode manual).
            if ($lockedScan->engine !== 'manual') {
                $ocrResult = is_array($lockedScan->result_json) ? $lockedScan->result_json : [];
                $pairs = [
                    [
                        'field' => 'date',
                        'ocr_value' => isset($ocrResult['date']) && $ocrResult['date'] !== null ? (string) $ocrResult['date'] : null,
                        'final_value' => $transaction->trx_date->format('Y-m-d'),
                    ],
                    [
                        'field' => 'total',
                        'ocr_value' => isset($ocrResult['total']) && $ocrResult['total'] !== null ? (string) $ocrResult['total'] : null,
                        'final_value' => (string) $transaction->amount,
                    ],
                    [
                        'field' => 'vendor',
                        'ocr_value' => isset($ocrResult['vendor']) && $ocrResult['vendor'] !== null ? (string) $ocrResult['vendor'] : null,
                        'final_value' => $transaction->counterparty,
                    ],
                ];

                $now = now();
                foreach ($pairs as $pair) {
                    OcrCorrection::query()->create([
                        'ocr_scan_id' => $lockedScan->id,
                        'field' => $pair['field'],
                        'ocr_value' => $pair['ocr_value'],
                        'final_value' => $pair['final_value'],
                        'created_at' => $now,
                    ]);

                    if ((string) ($pair['ocr_value'] ?? '') !== (string) ($pair['final_value'] ?? '')) {
                        $correctionsChangedCount++;
                    }
                }
            }

            $lockedScan->update([
                'status' => OcrScanStatus::Confirmed,
                'confirmed_transaction_id' => $transaction->id,
            ]);

            $attachmentsCount = $lockedScan->attachments()->count();

            $this->auditService->record(
                actor: $actor,
                entity: $lockedScan,
                action: 'ocr_scan.confirmed',
                oldValues: [
                    'status' => $scan->status instanceof OcrScanStatus ? $scan->status->value : (string) $scan->status,
                ],
                newValues: [
                    'status' => OcrScanStatus::Confirmed->value,
                    'confirmed_transaction_id' => $transaction->id,
                    'engine' => $lockedScan->engine,
                    'receipt_type' => $lockedScan->receipt_type?->value,
                    'attachments_count' => $attachmentsCount,
                    'corrections_changed_count' => $correctionsChangedCount,
                ],
                ip: $ip,
            );

            return $transaction;
        });
    }

    public function discard(OcrScan $scan, User $actor, ?string $ip = null): void
    {
        DB::transaction(function () use ($scan, $actor, $ip): void {
            $lockedScan = OcrScan::query()->whereKey($scan->id)->lockForUpdate()->firstOrFail();

            if ($lockedScan->isConfirmed()) {
                throw ValidationException::withMessages([
                    'scan' => 'Draf scan yang sudah dikonfirmasi menjadi transaksi tidak dapat dibuang (BR-05).',
                ]);
            }

            $deletedFiles = $this->attachmentService->deleteUnlinkedScanAttachments($lockedScan);
            $previousStatus = $lockedScan->status instanceof OcrScanStatus
                ? $lockedScan->status->value
                : (string) $lockedScan->status;

            $lockedScan->update([
                'status' => OcrScanStatus::Discarded,
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $lockedScan,
                action: 'ocr_scan.discarded',
                oldValues: ['status' => $previousStatus],
                newValues: [
                    'status' => OcrScanStatus::Discarded->value,
                    'deleted_files' => $deletedFiles,
                ],
                ip: $ip,
            );
        });
    }
}
