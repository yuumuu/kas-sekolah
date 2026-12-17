<?php

namespace App\Models;

use App\Enums\OcrScanStatus;
use App\Enums\ReceiptType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OcrScan extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'engine',
        'engine_version',
        'receipt_type',
        'is_handwritten',
        'raw_text',
        'result_json',
        'confidence_json',
        'processing_ms',
        'error',
        'confirmed_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => OcrScanStatus::class,
            'receipt_type' => ReceiptType::class,
            'is_handwritten' => 'boolean',
            'result_json' => 'array',
            'confidence_json' => 'array',
            'processing_ms' => 'integer',
        ];
    }

    public function isPending(): bool
    {
        return $this->status instanceof OcrScanStatus && $this->status->isPending();
    }

    public function isReviewable(): bool
    {
        return $this->status instanceof OcrScanStatus && $this->status->isReviewable();
    }

    public function isConfirmed(): bool
    {
        return $this->status === OcrScanStatus::Confirmed;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->orderBy('sort_order');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(OcrCorrection::class);
    }

    public function confirmedTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'confirmed_transaction_id');
    }
}
