<?php

namespace App\Services\Ocr;

use App\Models\AppSetting;
use App\Services\Ocr\Contracts\OcrProvider;

/**
 * Resolver penyedia OCR berdasarkan sakelar `app_settings.ocr_enabled` dan `config/ocr.php`.
 */
class OcrProviderManager
{
    public function __construct(
        private readonly ManualOcrProvider $manualProvider,
        private readonly FakeOcrProvider $fakeProvider,
        private readonly GeminiOcrProvider $geminiProvider,
    ) {}

    public function resolve(): OcrProvider
    {
        $setting = AppSetting::query()->first();
        $ocrEnabled = (bool) ($setting?->ocr_enabled ?? false);
        if (! $ocrEnabled) {
            return $this->manualProvider;
        }

        $driver = mb_strtolower($setting ? $setting->effectiveOcrDriver() : (string) config('ocr.driver', 'fake'));

        return match ($driver) {
            'gemini' => $this->geminiProvider,
            'manual' => $this->manualProvider,
            default => $this->fakeProvider,
        };
    }
}
