<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pengaturan teknis & identitas sistem (eksklusif peran Admin Sistem).
 * Nilai asli gemini_api_key TIDAK PERNAH disimpan ke AuditLog.
 */
class SystemSettingService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AppSetting $setting, array $data, User $actor, ?string $ip = null): AppSetting
    {
        return DB::transaction(function () use ($setting, $data, $actor, $ip): AppSetting {
            $oldValues = [
                'system_name' => $setting->system_name,
                'default_theme' => $setting->default_theme,
                'default_icon_pack' => $setting->default_icon_pack,
                'ocr_enabled' => $setting->ocr_enabled,
                'ocr_driver' => $setting->ocr_driver,
                'ocr_execution_mode' => $setting->ocr_execution_mode,
                'ocr_confidence_threshold' => $setting->ocr_confidence_threshold,
                'gemini_model' => $setting->gemini_model,
                'gemini_timeout' => $setting->gemini_timeout,
                'max_upload_size_mb' => $setting->max_upload_size_mb,
                'max_scan_photos' => $setting->max_scan_photos,
                'ocr_draft_retention_days' => $setting->ocr_draft_retention_days,
                'maintenance_notice' => $setting->maintenance_notice,
            ];

            $payload = [
                'system_name' => trim((string) $data['system_name']),
                'default_theme' => (string) $data['default_theme'],
                'default_icon_pack' => (string) $data['default_icon_pack'],
                'ocr_enabled' => (bool) $data['ocr_enabled'],
                'ocr_driver' => $this->nullableTrim($data['ocr_driver'] ?? null),
                'ocr_execution_mode' => $this->nullableTrim($data['ocr_execution_mode'] ?? null),
                'ocr_confidence_threshold' => isset($data['ocr_confidence_threshold']) && $data['ocr_confidence_threshold'] !== ''
                    ? round((float) $data['ocr_confidence_threshold'], 2)
                    : null,
                'gemini_model' => $this->nullableTrim($data['gemini_model'] ?? null),
                'gemini_timeout' => isset($data['gemini_timeout']) && $data['gemini_timeout'] !== ''
                    ? min(25, max(5, (int) $data['gemini_timeout']))
                    : null,
                'max_upload_size_mb' => (int) $data['max_upload_size_mb'],
                'max_scan_photos' => (int) $data['max_scan_photos'],
                'ocr_draft_retention_days' => (int) $data['ocr_draft_retention_days'],
                'maintenance_notice' => $this->nullableTrim($data['maintenance_notice'] ?? null),
            ];

            $apiKeyAction = null;
            if (! empty($data['clear_gemini_api_key'])) {
                $payload['gemini_api_key'] = null;
                $apiKeyAction = 'Dihapus';
            } elseif (isset($data['gemini_api_key']) && trim((string) $data['gemini_api_key']) !== '') {
                $payload['gemini_api_key'] = trim((string) $data['gemini_api_key']);
                $apiKeyAction = 'Diperbarui';
            }

            $setting->update($payload);

            $newValues = [
                'system_name' => $setting->system_name,
                'default_theme' => $setting->default_theme,
                'default_icon_pack' => $setting->default_icon_pack,
                'ocr_enabled' => $setting->ocr_enabled,
                'ocr_driver' => $setting->ocr_driver,
                'ocr_execution_mode' => $setting->ocr_execution_mode,
                'ocr_confidence_threshold' => $setting->ocr_confidence_threshold,
                'gemini_model' => $setting->gemini_model,
                'gemini_timeout' => $setting->gemini_timeout,
                'max_upload_size_mb' => $setting->max_upload_size_mb,
                'max_scan_photos' => $setting->max_scan_photos,
                'ocr_draft_retention_days' => $setting->ocr_draft_retention_days,
                'maintenance_notice' => $setting->maintenance_notice,
            ];

            if ($apiKeyAction !== null) {
                $oldValues['gemini_api_key_status'] = $apiKeyAction === 'Dihapus' ? 'Tersimpan' : 'Sebelumnya';
                $newValues['gemini_api_key_status'] = $apiKeyAction;
            }

            $this->auditService->record(
                actor: $actor,
                entity: $setting,
                action: 'system_setting.updated',
                oldValues: $oldValues,
                newValues: $newValues,
                ip: $ip,
            );

            return $setting;
        });
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
