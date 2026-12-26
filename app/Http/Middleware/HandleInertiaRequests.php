<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use App\Models\SchoolProfile;
use App\Services\AppNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $schoolProfile = null;
        $appSettings = null;
        $systemName = config('app.name', 'Buku Kas Sekolah');

        if (Schema::hasTable('school_profiles')) {
            $profile = SchoolProfile::query()->first();
            $schoolProfile = $profile?->only(['id', 'name', 'address', 'logo_path', 'treasurer_name', 'principal_name']);
        }

        if (Schema::hasTable('app_settings')) {
            $setting = AppSetting::query()->first();
            if ($setting !== null) {
                $systemName = $setting->system_name ?: $systemName;
                $appSettings = [
                    'system_name' => $systemName,
                    'sidebar_brand_mode' => $setting->sidebar_brand_mode ?: 'school',
                    'system_short_code' => $setting->system_short_code ?: 'KS',
                    'default_theme' => $setting->default_theme ?: 'light',
                    'default_icon_pack' => $setting->default_icon_pack ?: 'sticker',
                    'default_table_density' => $setting->default_table_density ?: 'compact',
                    'table_striped' => (bool) ($setting->table_striped ?? true),
                    'receipt_required_threshold' => $setting->receipt_required_threshold,
                    'max_upload_size_mb' => $setting->max_upload_size_mb,
                    'max_scan_photos' => $setting->max_scan_photos,
                    'cash_negative_policy' => $setting->cash_negative_policy->value,
                    'allow_future_transaction_date' => $setting->allow_future_transaction_date,
                    'auto_reference_no' => (bool) ($setting->auto_reference_no ?? true),
                    'ocr_enabled' => $setting->ocr_enabled,
                    'ocr_draft_retention_days' => $setting->ocr_draft_retention_days,
                    'maintenance_notice' => $setting->maintenance_notice,
                ];
            }
        }

        return [
            ...parent::share($request),
            'name' => $systemName,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'position' => $user->position,
                    'is_active' => $user->is_active,
                ] : null,
                'login_nonce' => $user ? (string) $request->session()->get('login_nonce', $request->session()->getId()) : null,
            ],
            'schoolProfile' => $schoolProfile,
            'appSettings' => $appSettings,
            'notifications' => fn () => $user
                ? app(AppNotificationService::class)->getHeaderSummary($user)
                : ['unread_count' => 0, 'recent' => []],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
