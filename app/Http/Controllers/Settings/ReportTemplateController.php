<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ReportTemplate;
use App\Services\ReportTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-MST-06: Pengelolaan preset template laporan (khusus bendahara).
 */
class ReportTemplateController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('create', ReportTemplate::class);

        $templates = ReportTemplate::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->map(fn (ReportTemplate $tpl) => [
                'id' => $tpl->id,
                'name' => $tpl->name,
                'is_default' => $tpl->is_default,
                'config' => array_merge(ReportTemplateService::defaultConfig(), is_array($tpl->config) ? $tpl->config : []),
                'updated_at' => $tpl->updated_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ]);

        return Inertia::render('settings/ReportTemplates', [
            'templates' => $templates,
            'defaultConfig' => ReportTemplateService::defaultConfig(),
        ]);
    }

    public function store(Request $request, ReportTemplateService $service): RedirectResponse
    {
        Gate::authorize('create', ReportTemplate::class);

        $validated = $this->validateTemplate($request);
        $service->create($validated, $request->user(), $request->ip());

        return back()->with('success', 'Template laporan berhasil ditambahkan.');
    }

    public function update(Request $request, ReportTemplate $reportTemplate, ReportTemplateService $service): RedirectResponse
    {
        Gate::authorize('update', $reportTemplate);

        $validated = $this->validateTemplate($request);
        $service->update($reportTemplate, $validated, $request->user(), $request->ip());

        return back()->with('success', 'Template laporan berhasil diperbarui.');
    }

    public function duplicate(Request $request, ReportTemplate $reportTemplate, ReportTemplateService $service): RedirectResponse
    {
        Gate::authorize('create', ReportTemplate::class);

        $service->duplicate($reportTemplate, $request->user(), $request->ip());

        return back()->with('success', 'Template laporan berhasil diduplikasi.');
    }

    public function setDefault(Request $request, ReportTemplate $reportTemplate, ReportTemplateService $service): RedirectResponse
    {
        Gate::authorize('update', $reportTemplate);

        $service->setDefault($reportTemplate, $request->user(), $request->ip());

        return back()->with('success', 'Template default berhasil diperbarui.');
    }

    public function destroy(Request $request, ReportTemplate $reportTemplate, ReportTemplateService $service): RedirectResponse
    {
        Gate::authorize('delete', $reportTemplate);

        $service->delete($reportTemplate, $request->user(), $request->ip());

        return back()->with('success', 'Template laporan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTemplate(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_default' => ['sometimes', 'boolean'],
            'config' => ['required', 'array'],
            'config.title' => ['required', 'string', 'max:150'],
            'config.subtitle' => ['nullable', 'string', 'max:255'],
            'config.show_header' => ['sometimes', 'boolean'],
            'config.header_align' => ['sometimes', 'in:left,center'],
            'config.header_text' => ['nullable', 'string', 'max:255'],
            'config.show_logo' => ['required', 'boolean'],
            'config.show_opening_balance' => ['required', 'boolean'],
            'config.show_transactions' => ['required', 'boolean'],
            'config.show_void_transactions' => ['required', 'boolean'],
            'config.show_category_recap' => ['required', 'boolean'],
            'config.show_account_recap' => ['required', 'boolean'],
            'config.show_fund_source_recap' => ['required', 'boolean'],
            'config.show_attachment_list' => ['required', 'boolean'],
            'config.show_attachment_images' => ['sometimes', 'boolean'],
            'config.show_footer' => ['sometimes', 'boolean'],
            'config.show_page_numbers' => ['sometimes', 'boolean'],
            'config.page_number_position' => ['sometimes', 'in:left,center,right'],
            'config.show_print_timestamp' => ['sometimes', 'boolean'],
            'config.watermark_enabled' => ['sometimes', 'boolean'],
            'config.watermark_text' => ['nullable', 'string', 'max:60'],
            'config.watermark_opacity' => ['sometimes', 'integer', 'min:5', 'max:30'],
            'config.left_signer_label' => ['nullable', 'string', 'max:150'],
            'config.left_signer_name' => ['nullable', 'string', 'max:150'],
            'config.right_signer_label' => ['nullable', 'string', 'max:150'],
            'config.right_signer_name' => ['nullable', 'string', 'max:150'],
            'config.footer_note' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
