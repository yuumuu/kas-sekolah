<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\SchoolProfile;
use App\Services\SystemSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SystemSettingController extends Controller
{
    public function edit(): Response
    {
        $setting = AppSetting::query()->firstOrCreate(['id' => 1]);
        Gate::authorize('manageSystem', $setting);

        $schoolProfile = SchoolProfile::query()->first();

        return Inertia::render('settings/System', [
            'system' => [
                'system_name' => $setting->system_name ?: config('app.name', 'Buku Kas Sekolah'),
                'sidebar_brand_mode' => $setting->sidebar_brand_mode ?: 'school',
                'system_short_code' => $setting->system_short_code ?: 'KS',
                'default_theme' => $setting->default_theme ?: 'light',
                'default_icon_pack' => $setting->default_icon_pack ?: 'sticker',
                'default_table_density' => $setting->default_table_density ?: 'compact',
                'table_striped' => (bool) $setting->table_striped,
                'auto_reference_no' => (bool) $setting->auto_reference_no,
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
            'schoolPreview' => [
                'name' => $schoolProfile?->name ?? 'Nama Sekolah',
                'logo_url' => $schoolProfile?->logo_path ? Storage::disk('public')->url($schoolProfile->logo_path) : null,
            ],
        ]);
    }

    public function update(Request $request, SystemSettingService $service): RedirectResponse
    {
        $setting = AppSetting::query()->firstOrCreate(['id' => 1]);
        Gate::authorize('manageSystem', $setting);

        $validated = $request->validate([
            'system_name' => ['required', 'string', 'max:120'],
            'sidebar_brand_mode' => ['sometimes', Rule::in(['school', 'system', 'both'])],
            'system_short_code' => ['sometimes', 'nullable', 'string', 'max:4'],
            'default_theme' => ['required', Rule::in(['light', 'dark', 'system'])],
            'default_icon_pack' => ['required', Rule::in(['sticker', 'solar', 'vadivam', 'pixelarticons'])],
            'default_table_density' => ['sometimes', Rule::in(['compact', 'comfortable'])],
            'table_striped' => ['sometimes', 'boolean'],
            'auto_reference_no' => ['sometimes', 'boolean'],
            'ocr_enabled' => ['required', 'boolean'],
            'ocr_driver' => ['required', Rule::in(['gemini', 'manual', 'fake'])],
            'ocr_execution_mode' => ['required', Rule::in(['queue', 'sync'])],
            'ocr_confidence_threshold' => ['required', 'numeric', 'min:0.50', 'max:0.99'],
            'gemini_api_key' => ['nullable', 'string', 'max:300'],
            'clear_gemini_api_key' => ['sometimes', 'boolean'],
            'gemini_model' => ['required', 'string', 'max:80', 'regex:/^[a-zA-Z0-9._-]+$/', 'not_regex:/\.\./'],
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
