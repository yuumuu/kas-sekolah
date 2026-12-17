<?php

namespace App\Services\Ocr;

use App\Services\Ocr\Contracts\OcrProvider;

/**
 * FR-OCR-15: Penyedia OCR mode manual tanpa mengirim gambar ke luar server.
 */
class ManualOcrProvider implements OcrProvider
{
    /**
     * @param  array<int, string>  $imagePaths
     */
    public function extract(array $imagePaths): OcrResult
    {
        return new OcrResult(
            date: null,
            total: null,
            vendor: null,
            receiptType: null,
            isHandwritten: false,
            hasReceiptKeywords: false,
            rawText: null,
            confidence: [
                'date' => 0.0,
                'total' => 0.0,
                'vendor' => 0.0,
            ],
            engine: 'manual',
            engineVersion: '1.0',
            notes: 'Mode manual aktif (ocr_enabled = false). Silakan isi rincian transaksi berdasarkan foto bukti.',
            suggestManual: true,
        );
    }

    public function engineName(): string
    {
        return 'manual';
    }
}
