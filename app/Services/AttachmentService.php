<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FR-TRX-05, BR-09, BR-13, NFR-04: Pengelolaan lampiran bukti privat (validasi MIME asli, hapus EXIF).
 */
class AttachmentService
{
    public const DISK = 'private_proofs';

    /**
     * @var array<string, string>
     */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /**
     * @var array<string, string>
     */
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly AuditService $auditService,
        private readonly LedgerService $ledgerService,
    ) {}

    public function computeHash(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                'attachments' => 'Berkas lampiran tidak dapat dibaca.',
            ]);
        }

        $hash = hash_file('sha256', $realPath);
        if ($hash === false) {
            throw ValidationException::withMessages([
                'attachments' => 'Gagal menghitung hash berkas lampiran.',
            ]);
        }

        return $hash;
    }

    /**
     * @return array{mime: string, extension: string, sha256: string}
     */
    public function validateFile(UploadedFile $file, AppSetting $setting): array
    {
        $maxBytes = max(1, $setting->max_upload_size_mb) * 1024 * 1024;
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                'attachments' => "Ukuran berkas \"{$file->getClientOriginalName()}\" harus di antara 1 byte dan {$setting->max_upload_size_mb} MB.",
            ]);
        }

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                'attachments' => 'Berkas lampiran tidak valid atau rusak.',
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($realPath);

        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw ValidationException::withMessages([
                'attachments' => "Tipe berkas \"{$file->getClientOriginalName()}\" tidak didukung. Gunakan JPG, PNG, WebP, atau PDF.",
            ]);
        }

        if ($mime === 'application/pdf') {
            $handle = @fopen($realPath, 'rb');
            $header = $handle !== false ? (string) fread($handle, 5) : '';
            if ($handle !== false) {
                fclose($handle);
            }
            if ($header !== '%PDF-') {
                throw ValidationException::withMessages([
                    'attachments' => "Berkas PDF \"{$file->getClientOriginalName()}\" tidak valid.",
                ]);
            }
        }

        return [
            'mime' => $mime,
            'extension' => self::ALLOWED_MIMES[$mime],
            'sha256' => $this->computeHash($file),
        ];
    }

    /**
     * Validasi berkas khusus foto kuitansi OCR (JPG, PNG, WebP — FR-OCR-01, NFR-04).
     *
     * @return array{mime: string, extension: string, sha256: string}
     */
    public function validateImageFile(UploadedFile $file, AppSetting $setting, string $errorKey = 'photos'): array
    {
        $maxBytes = max(1, $setting->max_upload_size_mb) * 1024 * 1024;
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                $errorKey => "Ukuran foto \"{$file->getClientOriginalName()}\" harus di antara 1 byte dan {$setting->max_upload_size_mb} MB.",
            ]);
        }

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                $errorKey => 'Berkas foto tidak valid atau rusak.',
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($realPath);

        if (! isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            throw ValidationException::withMessages([
                $errorKey => "Tipe berkas \"{$file->getClientOriginalName()}\" tidak didukung untuk pindai kuitansi. Gunakan foto JPG, PNG, atau WebP.",
            ]);
        }

        return [
            'mime' => $mime,
            'extension' => self::ALLOWED_IMAGE_MIMES[$mime],
            'sha256' => $this->computeHash($file),
        ];
    }

    /**
     * Simpan 1..N foto kuitansi untuk draf scan OCR ke disk privat (EXIF dihapus via GD — NFR-04).
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, Attachment>
     */
    public function storeForOcrScan(
        OcrScan $scan,
        array $files,
        User $actor,
        ?string $ip = null,
    ): array {
        if ($files === []) {
            return [];
        }

        $setting = AppSetting::query()->firstOrFail();
        $stored = [];
        $sortOrder = 0;
        $folder = 'ocr/'.CarbonImmutable::now('Asia/Jakarta')->format('Y/m');

        foreach ($files as $file) {
            $meta = $this->validateImageFile($file, $setting, 'photos');
            $binary = $this->prepareSanitizedBinary($file, $meta['mime']);
            $path = $folder.'/'.Str::uuid().'.'.$meta['extension'];

            Storage::disk(self::DISK)->put($path, $binary);

            $attachment = Attachment::query()->create([
                'transaction_id' => null,
                'ocr_scan_id' => $scan->id,
                'sort_order' => $sortOrder++,
                'disk' => self::DISK,
                'path' => $path,
                'original_name' => $this->sanitizeDisplayFilename($file->getClientOriginalName()),
                'mime' => $meta['mime'],
                'size' => strlen($binary),
                'sha256' => $meta['sha256'],
                'uploaded_by' => $actor->id,
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $attachment,
                action: 'attachment.uploaded',
                newValues: [
                    'ocr_scan_id' => $scan->id,
                    'original_name' => $attachment->original_name,
                    'mime' => $attachment->mime,
                    'size' => $attachment->size,
                    'sha256' => $attachment->sha256,
                ],
                ip: $ip,
            );

            $stored[] = $attachment;
        }

        return $stored;
    }

    /**
     * Hapus berkas fisik & metadata lampiran draf OCR yang belum tertaut ke transaksi mana pun.
     */
    public function deleteUnlinkedScanAttachments(OcrScan $scan): int
    {
        $attachments = Attachment::query()
            ->where('ocr_scan_id', $scan->id)
            ->whereNull('transaction_id')
            ->get();

        $deleted = 0;
        foreach ($attachments as $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
            $attachment->delete();
            $deleted++;
        }

        return $deleted;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, Attachment>
     */
    public function storeForTransaction(
        Transaction $transaction,
        array $files,
        User $actor,
        ?string $ip = null,
        int $startingSortOrder = 0,
    ): array {
        if ($files === []) {
            return [];
        }

        $setting = AppSetting::query()->firstOrFail();
        $stored = [];
        $sortOrder = $startingSortOrder;
        $folder = CarbonImmutable::now('Asia/Jakarta')->format('Y/m');

        foreach ($files as $file) {
            $meta = $this->validateFile($file, $setting);
            $binary = $this->prepareSanitizedBinary($file, $meta['mime']);
            $path = $folder.'/'.Str::uuid().'.'.$meta['extension'];

            Storage::disk(self::DISK)->put($path, $binary);

            $attachment = Attachment::query()->create([
                'transaction_id' => $transaction->id,
                'ocr_scan_id' => null,
                'sort_order' => $sortOrder++,
                'disk' => self::DISK,
                'path' => $path,
                'original_name' => $this->sanitizeDisplayFilename($file->getClientOriginalName()),
                'mime' => $meta['mime'],
                'size' => strlen($binary),
                'sha256' => $meta['sha256'],
                'uploaded_by' => $actor->id,
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $attachment,
                action: 'attachment.uploaded',
                newValues: [
                    'transaction_id' => $transaction->id,
                    'original_name' => $attachment->original_name,
                    'mime' => $attachment->mime,
                    'size' => $attachment->size,
                    'sha256' => $attachment->sha256,
                ],
                ip: $ip,
            );

            $stored[] = $attachment;
        }

        return $stored;
    }

    public function delete(
        Attachment $attachment,
        User $actor,
        ?string $ip = null,
        bool $skipThresholdCheck = false,
    ): void {
        $disk = $attachment->disk;
        $path = $attachment->path;

        DB::transaction(function () use ($attachment, $actor, $ip, $skipThresholdCheck): void {
            if ($attachment->transaction_id !== null) {
                $transaction = Transaction::query()->whereKey($attachment->transaction_id)->lockForUpdate()->first();
                if ($transaction !== null) {
                    if ($transaction->isVoid()) {
                        throw ValidationException::withMessages([
                            'attachments' => 'Lampiran pada transaksi yang sudah dibatalkan tidak dapat dihapus.',
                        ]);
                    }

                    if ($this->ledgerService->isPeriodClosed($transaction->period())) {
                        throw ValidationException::withMessages([
                            'attachments' => 'Periode transaksi sudah ditutup sehingga lampiran tidak dapat dihapus.',
                        ]);
                    }

                    if (! $skipThresholdCheck && $transaction->type === TransactionType::Out) {
                        $setting = AppSetting::query()->first();
                        $threshold = (int) ($setting?->receipt_required_threshold ?? 0);
                        $remaining = Attachment::query()
                            ->where('transaction_id', $transaction->id)
                            ->whereKeyNot($attachment->id)
                            ->count();

                        if ($threshold > 0 && $transaction->amount >= $threshold && $remaining < 1) {
                            throw ValidationException::withMessages([
                                'attachments' => 'Bukti terakhir tidak dapat dihapus karena nominal pengeluaran mencapai ambang wajib bukti.',
                            ]);
                        }
                    }
                }
            }

            $this->auditService->record(
                actor: $actor,
                entity: $attachment,
                action: 'attachment.deleted',
                oldValues: [
                    'transaction_id' => $attachment->transaction_id,
                    'original_name' => $attachment->original_name,
                    'mime' => $attachment->mime,
                    'size' => $attachment->size,
                    'sha256' => $attachment->sha256,
                ],
                ip: $ip,
            );

            $attachment->delete();
        });

        Storage::disk($disk)->delete($path);
    }

    public function streamResponse(Attachment $attachment, bool $download = false): StreamedResponse
    {
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $disposition = $download ? 'attachment' : 'inline';
        $safeFilename = $this->sanitizeHeaderFilename($attachment->original_name);

        return Storage::disk($attachment->disk)->response(
            $attachment->path,
            $safeFilename,
            [
                'Content-Type' => $attachment->mime,
                'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
                'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
            ],
        );
    }

    private function prepareSanitizedBinary(UploadedFile $file, string $mime): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                'attachments' => 'Berkas lampiran tidak dapat dibaca.',
            ]);
        }

        if ($mime === 'application/pdf') {
            $binary = file_get_contents($realPath);
            if ($binary === false) {
                throw ValidationException::withMessages([
                    'attachments' => 'Gagal membaca berkas PDF.',
                ]);
            }

            return $binary;
        }

        // Re-encode gambar via GD agar seluruh metadata EXIF terhapus (NFR-04).
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if ($image === false) {
            throw ValidationException::withMessages([
                'attachments' => "Berkas gambar \"{$file->getClientOriginalName()}\" tidak valid atau rusak.",
            ]);
        }

        ob_start();
        $encoded = match ($mime) {
            'image/jpeg' => imagejpeg($image, null, 88),
            'image/png' => $this->encodePng($image),
            'image/webp' => imagewebp($image, null, 85),
            default => false,
        };
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        if (! $encoded || $binary === '') {
            throw ValidationException::withMessages([
                'attachments' => "Gagal memproses gambar \"{$file->getClientOriginalName()}\".",
            ]);
        }

        return $binary;
    }

    private function encodePng(\GdImage $image): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return imagepng($image, null, 6);
    }

    private function sanitizeDisplayFilename(string $filename): string
    {
        $base = basename($filename);
        $clean = preg_replace('/[\x00-\x1F\x7F]+/', '', $base) ?? 'lampiran';

        return Str::limit($clean !== '' ? $clean : 'lampiran', 250, '');
    }

    private function sanitizeHeaderFilename(string $filename): string
    {
        $clean = str_replace(['"', '\\', "\r", "\n"], '', basename($filename));

        return $clean !== '' ? $clean : 'lampiran';
    }
}
