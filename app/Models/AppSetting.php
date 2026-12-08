<?php

namespace App\Models;

use App\Enums\CashNegativePolicy;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $attributes = [
        'receipt_required_threshold' => 100000,
        'max_upload_size_mb' => 10,
        'max_scan_photos' => 5,
        'cash_negative_policy' => 'warn',
        'allow_future_transaction_date' => false,
        'ocr_enabled' => false,
        'ocr_draft_retention_days' => 14,
    ];

    protected $fillable = [
        'id',
        'receipt_required_threshold',
        'max_upload_size_mb',
        'max_scan_photos',
        'cash_negative_policy',
        'allow_future_transaction_date',
        'ocr_enabled',
        'ocr_draft_retention_days',
    ];

    protected function casts(): array
    {
        return [
            'receipt_required_threshold' => 'integer',
            'max_upload_size_mb' => 'integer',
            'max_scan_photos' => 'integer',
            'cash_negative_policy' => CashNegativePolicy::class,
            'allow_future_transaction_date' => 'boolean',
            'ocr_enabled' => 'boolean',
            'ocr_draft_retention_days' => 'integer',
        ];
    }
}
