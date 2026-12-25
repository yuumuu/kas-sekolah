<?php

namespace App\Services;

use App\Models\ReportTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-MST-06 & BR-11: Pengelolaan template laporan bulanan.
 * Template hanya mengatur tampilan dan susunan bagian, bukan perhitungan angka.
 */
class ReportTemplateService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @return array<string, bool|string>
     */
    public static function defaultConfig(): array
    {
        return [
            'title' => 'LAPORAN KAS BULANAN',
            'subtitle' => 'Penerimaan dan Pengeluaran Kas Sekolah',
            'show_header' => true,
            'header_align' => 'left',
            'header_text' => '',
            'show_logo' => true,
            'show_opening_balance' => true,
            'show_transactions' => true,
            'show_void_transactions' => false,
            'show_category_recap' => true,
            'show_account_recap' => true,
            'show_fund_source_recap' => true,
            'show_attachment_list' => true,
            'show_attachment_images' => true,
            'show_footer' => true,
            'show_page_numbers' => true,
            'page_number_position' => 'right',
            'show_print_timestamp' => true,
            'watermark_enabled' => false,
            'watermark_text' => '',
            'watermark_opacity' => 10,
            'left_signer_label' => "Mengetahui,\nKepala Sekolah",
            'left_signer_name' => '',
            'right_signer_label' => 'Bendahara Sekolah',
            'right_signer_name' => '',
            'footer_note' => '',
        ];
    }

    /**
     * @param  array{name: string, is_default?: bool, config: array<string, mixed>}  $data
     */
    public function create(array $data, User $actor, ?string $ip = null): ReportTemplate
    {
        return DB::transaction(function () use ($data, $actor, $ip): ReportTemplate {
            $isDefault = (bool) ($data['is_default'] ?? false);
            $hasAnyTemplate = ReportTemplate::query()->exists();
            if (! $hasAnyTemplate) {
                $isDefault = true;
            }

            if ($isDefault) {
                ReportTemplate::query()->where('is_default', true)->update(['is_default' => false]);
            }

            $template = ReportTemplate::query()->create([
                'name' => trim($data['name']),
                'is_default' => $isDefault,
                'config' => $this->normalizeConfig($data['config']),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $template,
                action: 'report_template.created',
                newValues: [
                    'name' => $template->name,
                    'is_default' => $template->is_default,
                    'config' => $template->config,
                ],
                ip: $ip,
            );

            return $template;
        });
    }

    /**
     * @param  array{name: string, is_default?: bool, config: array<string, mixed>}  $data
     */
    public function update(ReportTemplate $template, array $data, User $actor, ?string $ip = null): ReportTemplate
    {
        return DB::transaction(function () use ($template, $data, $actor, $ip): ReportTemplate {
            $locked = ReportTemplate::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
            $requestedDefault = (bool) ($data['is_default'] ?? $locked->is_default);

            if ($locked->is_default && ! $requestedDefault) {
                $otherDefaultExists = ReportTemplate::query()
                    ->whereKeyNot($locked->id)
                    ->where('is_default', true)
                    ->exists();

                if (! $otherDefaultExists) {
                    throw ValidationException::withMessages([
                        'is_default' => 'Tidak dapat menonaktifkan status default tanpa memilih template default lain terlebih dahulu.',
                    ]);
                }
            }

            if ($requestedDefault && ! $locked->is_default) {
                ReportTemplate::query()->whereKeyNot($locked->id)->where('is_default', true)->update(['is_default' => false]);
            }

            $oldValues = [
                'name' => $locked->name,
                'is_default' => $locked->is_default,
                'config' => $locked->config,
            ];

            $locked->update([
                'name' => trim($data['name']),
                'is_default' => $requestedDefault,
                'config' => $this->normalizeConfig($data['config']),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $locked,
                action: 'report_template.updated',
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'is_default' => $locked->is_default,
                    'config' => $locked->config,
                ],
                ip: $ip,
            );

            return $locked;
        });
    }

    public function duplicate(ReportTemplate $template, User $actor, ?string $ip = null): ReportTemplate
    {
        return DB::transaction(function () use ($template, $actor, $ip): ReportTemplate {
            $copy = ReportTemplate::query()->create([
                'name' => mb_substr($template->name.' (Salinan)', 0, 120),
                'is_default' => false,
                'config' => $this->normalizeConfig($template->config ?? []),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $copy,
                action: 'report_template.duplicated',
                oldValues: ['source_template_id' => $template->id, 'source_name' => $template->name],
                newValues: ['name' => $copy->name, 'is_default' => $copy->is_default],
                ip: $ip,
            );

            return $copy;
        });
    }

    public function setDefault(ReportTemplate $template, User $actor, ?string $ip = null): ReportTemplate
    {
        return DB::transaction(function () use ($template, $actor, $ip): ReportTemplate {
            $locked = ReportTemplate::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
            $wasDefault = $locked->is_default;

            ReportTemplate::query()->whereKeyNot($locked->id)->where('is_default', true)->update(['is_default' => false]);
            $locked->update(['is_default' => true]);

            $this->auditService->record(
                actor: $actor,
                entity: $locked,
                action: 'report_template.set_default',
                oldValues: ['is_default' => $wasDefault],
                newValues: ['is_default' => true],
                ip: $ip,
            );

            return $locked;
        });
    }

    public function delete(ReportTemplate $template, User $actor, ?string $ip = null): void
    {
        DB::transaction(function () use ($template, $actor, $ip): void {
            $locked = ReportTemplate::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_default) {
                throw ValidationException::withMessages([
                    'template' => 'Template default tidak dapat dihapus. Jadikan template lain sebagai default terlebih dahulu.',
                ]);
            }

            if (ReportTemplate::query()->count() <= 1) {
                throw ValidationException::withMessages([
                    'template' => 'Minimal harus tersisa satu template laporan aktif.',
                ]);
            }

            $this->auditService->record(
                actor: $actor,
                entity: $locked,
                action: 'report_template.deleted',
                oldValues: [
                    'name' => $locked->name,
                    'is_default' => $locked->is_default,
                ],
                ip: $ip,
            );

            $locked->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, bool|int|string>
     */
    private function normalizeConfig(array $raw): array
    {
        $defaults = self::defaultConfig();
        $headerAlign = in_array($raw['header_align'] ?? null, ['left', 'center'], true)
            ? (string) $raw['header_align']
            : (string) $defaults['header_align'];
        $pageNumPos = in_array($raw['page_number_position'] ?? null, ['left', 'center', 'right'], true)
            ? (string) $raw['page_number_position']
            : (string) $defaults['page_number_position'];
        $watermarkOpacity = isset($raw['watermark_opacity']) && is_numeric($raw['watermark_opacity'])
            ? min(30, max(5, (int) $raw['watermark_opacity']))
            : (int) $defaults['watermark_opacity'];

        return [
            'title' => trim((string) ($raw['title'] ?? $defaults['title'])) ?: (string) $defaults['title'],
            'subtitle' => trim((string) ($raw['subtitle'] ?? $defaults['subtitle'])),
            'show_header' => (bool) ($raw['show_header'] ?? $defaults['show_header']),
            'header_align' => $headerAlign,
            'header_text' => trim((string) ($raw['header_text'] ?? $defaults['header_text'])),
            'show_logo' => (bool) ($raw['show_logo'] ?? $defaults['show_logo']),
            'show_opening_balance' => (bool) ($raw['show_opening_balance'] ?? $defaults['show_opening_balance']),
            'show_transactions' => (bool) ($raw['show_transactions'] ?? $defaults['show_transactions']),
            'show_void_transactions' => (bool) ($raw['show_void_transactions'] ?? $defaults['show_void_transactions']),
            'show_category_recap' => (bool) ($raw['show_category_recap'] ?? $defaults['show_category_recap']),
            'show_account_recap' => (bool) ($raw['show_account_recap'] ?? $defaults['show_account_recap']),
            'show_fund_source_recap' => (bool) ($raw['show_fund_source_recap'] ?? $defaults['show_fund_source_recap']),
            'show_attachment_list' => (bool) ($raw['show_attachment_list'] ?? $defaults['show_attachment_list']),
            'show_attachment_images' => (bool) ($raw['show_attachment_images'] ?? $defaults['show_attachment_images']),
            'show_footer' => (bool) ($raw['show_footer'] ?? $defaults['show_footer']),
            'show_page_numbers' => (bool) ($raw['show_page_numbers'] ?? $defaults['show_page_numbers']),
            'page_number_position' => $pageNumPos,
            'show_print_timestamp' => (bool) ($raw['show_print_timestamp'] ?? $defaults['show_print_timestamp']),
            'watermark_enabled' => (bool) ($raw['watermark_enabled'] ?? $defaults['watermark_enabled']),
            'watermark_text' => trim((string) ($raw['watermark_text'] ?? $defaults['watermark_text'])),
            'watermark_opacity' => $watermarkOpacity,
            'left_signer_label' => trim((string) ($raw['left_signer_label'] ?? $defaults['left_signer_label'])),
            'left_signer_name' => trim((string) ($raw['left_signer_name'] ?? $defaults['left_signer_name'])),
            'right_signer_label' => trim((string) ($raw['right_signer_label'] ?? $defaults['right_signer_label'])),
            'right_signer_name' => trim((string) ($raw['right_signer_name'] ?? $defaults['right_signer_name'])),
            'footer_note' => trim((string) ($raw['footer_note'] ?? $defaults['footer_note'])),
        ];
    }
}
