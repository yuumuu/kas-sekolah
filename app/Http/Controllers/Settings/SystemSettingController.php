<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\SystemSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SystemSettingController extends Controller
{
    public function edit(): Response
    {
        $setting = AppSetting::query()->firstOrCreate(['id' => 1]);
        Gate::authorize('manageSystem', $setting);

        return Inertia::render('settings/System', [
            'system' => [
                'system_name' => $setting->system_name ?: config('app.name', 'Buku Kas Sekolah'),
                'default_theme' => $setting->default_theme ?: 'light',
                'default_icon_pack' => $setting->default_icon_pack ?: 'sticker',
                'ocr_enabled' => $setting->ocr_enabled,
                'ocr_driver' => $setting->ocr_driver ?? (string) config('ocr.driver', 'fake'),
                'ocr_execution_mode' => $setting->ocr_execution_mode ?? (string) config('ocr.execution_mode', 'queue'),
                'ocr_confidence_threshold' => $setting->effectiveOcrConfidenceThreshold(),
                'gemini_model' => $setting->effectiveGeminiModel(),
                'gemini_timeout' => $setting->effectiveGeminiTimeout(),
                'max_upload_size_mb' => $setting->max_upload_size_mb,
                'max_scan_photos' => $setting->max_scan_photos,
                'ocr_draft_retention_days' => $setting->ocr_draft_retention_days,
                'maintenance_notice' => $setting->maintenance_notice ?? '',
                'has_stored_gemini_api_key' => $setting->hasStoredGeminiApiKey(),
                'has_env_gemini_api_key' => trim((string) config('ocr.gemini.api_key', '')) !== '',
                'masked_gemini_api_key' => $setting->maskedGeminiApiKey(),
            ],
        ]);
    }

    public function update(Request $request, SystemSettingService $service): RedirectResponse
    {
        $setting = AppSetting::query()->firstOrCreate(['id' => 1]);
        Gate::authorize('manageSystem', $setting);

        $validated = $request->validate([
            'system_name' => ['required', 'string', 'max:120'],
            'default_theme' => ['required', Rule::in(['light', 'dark', 'system'])],
            'default_icon_pack' => ['required', Rule::in(['sticker', 'solar', 'vadivam', 'pixelarticons'])],
            'ocr_enabled' => ['required', 'boolean'],
            'ocr_driver' => ['required', Rule::in(['gemini', 'manual', 'fake'])],
            'ocr_execution_mode' => ['required', Rule::in(['queue', 'sync'])],
            'ocr_confidence_threshold' => ['required', 'numeric', 'min:0.50', 'max:0.99'],
            'gemini_api_key' => ['nullable', 'string', 'max:300'],
            'clear_gemini_api_key' => ['sometimes', 'boolean'],
            'gemini_model' => ['required', 'string', 'max:80'],
            'gemini_timeout' => ['required', 'integer', 'min:5', 'max:25'],
            'max_upload_size_mb' => ['required', 'integer', 'min:1', 'max:20'],
            'max_scan_photos' => ['required', 'integer', 'min:1', 'max:5'],
            'ocr_draft_retention_days' => ['required', 'integer', 'min:1', 'max:90'],
            'maintenance_notice' => ['nullable', 'string', 'max:255'],
        ]);

        $service->update($setting, $validated, $request->user(), $request->ip());

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
