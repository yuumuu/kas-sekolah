<?php

namespace App\Models;

use App\Enums\CashNegativePolicy;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $attributes = [
        'system_name' => 'Buku Kas Sekolah',
        'default_theme' => 'light',
        'default_icon_pack' => 'sticker',
        'receipt_required_threshold' => 100000,
        'max_upload_size_mb' => 10,
        'max_scan_photos' => 5,
        'cash_negative_policy' => 'warn',
        'allow_future_transaction_date' => false,
        'ocr_enabled' => false,
        'ocr_draft_retention_days' => 14,
    ];

    protected $hidden = [
        'gemini_api_key',
    ];

    protected $fillable = [
        'id',
        'system_name',
        'default_theme',
        'default_icon_pack',
        'receipt_required_threshold',
        'max_upload_size_mb',
        'max_scan_photos',
        'cash_negative_policy',
        'allow_future_transaction_date',
        'ocr_enabled',
        'ocr_driver',
        'ocr_execution_mode',
        'ocr_confidence_threshold',
        'gemini_api_key',
        'gemini_model',
        'gemini_timeout',
        'ocr_draft_retention_days',
        'maintenance_notice',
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
            'ocr_confidence_threshold' => 'float',
            'gemini_api_key' => 'encrypted',
            'gemini_timeout' => 'integer',
            'ocr_draft_retention_days' => 'integer',
        ];
    }

    public function hasGeminiApiKey(): bool
    {
        return trim((string) ($this->gemini_api_key ?? '')) !== ''
            || trim((string) config('ocr.gemini.api_key', '')) !== '';
    }

    public function hasStoredGeminiApiKey(): bool
    {
        return trim((string) ($this->gemini_api_key ?? '')) !== '';
    }

    public function maskedGeminiApiKey(): ?string
    {
        $raw = trim((string) ($this->gemini_api_key ?? ''));
        if ($raw === '') {
            return null;
        }

        $len = strlen($raw);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($raw, 0, 4).str_repeat('•', min(12, $len - 8)).substr($raw, -4);
    }

    public function effectiveOcrDriver(): string
    {
        $val = trim((string) ($this->ocr_driver ?? ''));

        return $val !== '' ? $val : (string) config('ocr.driver', 'fake');
    }

    public function effectiveOcrExecutionMode(): string
    {
        $val = trim((string) ($this->ocr_execution_mode ?? ''));

        return $val !== '' ? $val : (string) config('ocr.execution_mode', 'queue');
    }

    public function effectiveOcrConfidenceThreshold(): float
    {
        return $this->ocr_confidence_threshold !== null
            ? (float) $this->ocr_confidence_threshold
            : (float) config('ocr.confidence_threshold', 0.75);
    }

    public function effectiveGeminiApiKey(): string
    {
        $stored = trim((string) ($this->gemini_api_key ?? ''));
        if ($stored !== '') {
            return $stored;
        }

        return trim((string) config('ocr.gemini.api_key', ''));
    }

    public function effectiveGeminiModel(): string
    {
        $val = trim((string) ($this->gemini_model ?? ''));

        return $val !== '' ? $val : (string) config('ocr.gemini.model', 'gemini-2.5-flash');
    }

    public function effectiveGeminiTimeout(): int
    {
        $raw = $this->gemini_timeout !== null
            ? (int) $this->gemini_timeout
            : (int) config('ocr.gemini.timeout', 25);

        return min(25, max(5, $raw));
    }
}
