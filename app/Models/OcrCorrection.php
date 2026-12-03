<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OcrCorrection extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'ocr_scan_id',
        'field',
        'ocr_value',
        'final_value',
        'created_at',
    ];

    public function ocrScan(): BelongsTo
    {
        return $this->belongsTo(OcrScan::class);
    }
}
