<?php

namespace App\Http\Controllers\Settings;

use App\Enums\CashNegativePolicy;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\AppSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AppSettingController extends Controller
{
    public function edit(): Response
    {
        $setting = AppSetting::query()->firstOrCreate(['id' => 1]);
        Gate::authorize('update', $setting);

        return Inertia::render('settings/General', [
            'setting' => [
                'id' => $setting->id,
                'receipt_required_threshold' => $setting->receipt_required_threshold,
                'max_upload_size_mb' => $setting->max_upload_size_mb,
                'max_scan_photos' => $setting->max_scan_photos,
                'cash_negative_policy' => $setting->cash_negative_policy->value,
                'allow_future_transaction_date' => $setting->allow_future_transaction_date,
                'ocr_enabled' => $setting->ocr_enabled,
                'ocr_draft_retention_days' => $setting->ocr_draft_retention_days,
            ],
            'ocrExecutionMode' => config('ocr.execution_mode'),
            'ocrDriver' => config('ocr.driver'),
            'geminiModel' => config('ocr.gemini.model'),
        ]);
    }

    public function update(Request $request, AppSettingService $service): RedirectResponse
    {
        $setting = AppSetting::query()->firstOrCreate(['id' => 1]);
        Gate::authorize('update', $setting);

        $validated = $request->validate([
            'receipt_required_threshold' => ['required', 'integer', 'min:0'],
            'max_upload_size_mb' => ['required', 'integer', 'min:1', 'max:20'],
            'max_scan_photos' => ['required', 'integer', 'min:1', 'max:5'],
            'cash_negative_policy' => ['required', Rule::enum(CashNegativePolicy::class)],
            'allow_future_transaction_date' => ['required', 'boolean'],
            'ocr_enabled' => ['required', 'boolean'],
            'ocr_draft_retention_days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        $service->update($setting, $validated, $request->user(), $request->ip());

        return back()->with('success', 'Pengaturan umum berhasil disimpan.');
    }
}
