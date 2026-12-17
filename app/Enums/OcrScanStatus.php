<?php

namespace App\Enums;

/**
 * Siklus hidup status pemindaian kuitansi OCR (SRS Bagian 3.3).
 */
enum OcrScanStatus: string
{
    case Uploaded = 'uploaded';
    case Queued = 'queued';
    case Processing = 'processing';
    case NeedsReview = 'needs_review';
    case Confirmed = 'confirmed';
    case Discarded = 'discarded';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Terunggah',
            self::Queued => 'Dalam Antrean',
            self::Processing => 'Sedang Diproses',
            self::NeedsReview => 'Perlu Diperiksa',
            self::Confirmed => 'Terkonfirmasi',
            self::Discarded => 'Dibuang',
            self::Failed => 'Gagal Diproses',
        };
    }

    public function isPending(): bool
    {
        return in_array($this, [self::Uploaded, self::Queued, self::Processing], true);
    }

    public function isReviewable(): bool
    {
        return in_array($this, [self::NeedsReview, self::Failed], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Confirmed, self::Discarded], true);
    }
}
