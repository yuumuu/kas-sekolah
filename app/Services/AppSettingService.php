<?php

namespace App\Services;

use App\Enums\CashNegativePolicy;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * FR-MST-04: Pengaturan umum aplikasi kas sekolah.
 */
class AppSettingService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{
     *     receipt_required_threshold: int,
     *     max_upload_size_mb: int,
     *     max_scan_photos: int,
     *     cash_negative_policy: string,
     *     allow_future_transaction_date: bool,
     *     ocr_enabled: bool,
     *     ocr_draft_retention_days: int
     * }  $data
     */
    public function update(AppSetting $setting, array $data, User $actor, ?string $ip = null): AppSetting
    {
        return DB::transaction(function () use ($setting, $data, $actor, $ip): AppSetting {
            $oldValues = [
                'receipt_required_threshold' => $setting->receipt_required_threshold,
                'max_upload_size_mb' => $setting->max_upload_size_mb,
                'max_scan_photos' => $setting->max_scan_photos,
                'cash_negative_policy' => $setting->cash_negative_policy->value,
                'allow_future_transaction_date' => $setting->allow_future_transaction_date,
                'ocr_enabled' => $setting->ocr_enabled,
                'ocr_draft_retention_days' => $setting->ocr_draft_retention_days,
            ];

            $setting->update([
                'receipt_required_threshold' => (int) $data['receipt_required_threshold'],
                'max_upload_size_mb' => (int) $data['max_upload_size_mb'],
                'max_scan_photos' => (int) $data['max_scan_photos'],
                'cash_negative_policy' => CashNegativePolicy::from($data['cash_negative_policy']),
                'allow_future_transaction_date' => (bool) $data['allow_future_transaction_date'],
                'ocr_enabled' => (bool) $data['ocr_enabled'],
                'ocr_draft_retention_days' => (int) $data['ocr_draft_retention_days'],
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $setting,
                action: 'app_setting.updated',
                oldValues: $oldValues,
                newValues: [
                    'receipt_required_threshold' => $setting->receipt_required_threshold,
                    'max_upload_size_mb' => $setting->max_upload_size_mb,
                    'max_scan_photos' => $setting->max_scan_photos,
                    'cash_negative_policy' => $setting->cash_negative_policy->value,
                    'allow_future_transaction_date' => $setting->allow_future_transaction_date,
                    'ocr_enabled' => $setting->ocr_enabled,
                    'ocr_draft_retention_days' => $setting->ocr_draft_retention_days,
                ],
                ip: $ip,
            );

            return $setting;
        });
    }
}
