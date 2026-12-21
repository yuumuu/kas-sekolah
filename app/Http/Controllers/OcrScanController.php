<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\OcrScanStatus;
use App\Enums\ReceiptType;
use App\Http\Requests\Ocr\ConfirmOcrScanRequest;
use App\Http\Requests\Ocr\StoreOcrScanRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrScan;
use App\Services\Ocr\CategorySuggestionService;
use App\Services\OcrScanService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-OCR-01..16: Controller tipis untuk alur unggah, status polling, verifikasi, konfirmasi, dan pembuangan draf OCR.
 */
class OcrScanController extends Controller
{
    public function create(): Response
    {
        Gate::authorize('create', OcrScan::class);

        $recentDrafts = OcrScan::query()
            ->withCount('attachments')
            ->whereNull('confirmed_transaction_id')
            ->whereIn('status', [
                OcrScanStatus::Uploaded->value,
                OcrScanStatus::Queued->value,
                OcrScanStatus::Processing->value,
                OcrScanStatus::NeedsReview->value,
                OcrScanStatus::Failed->value,
            ])
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (OcrScan $scan): array => [
                'id' => $scan->id,
                'status' => $scan->status instanceof OcrScanStatus ? $scan->status->value : (string) $scan->status,
                'status_label' => $scan->status instanceof OcrScanStatus ? $scan->status->label() : (string) $scan->status,
                'engine' => $scan->engine,
                'receipt_type' => $scan->receipt_type?->value,
                'attachments_count' => $scan->attachments_count,
                'vendor' => $scan->result_json['vendor'] ?? null,
                'total' => $scan->result_json['total'] ?? null,
                'created_at' => $scan->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ])
            ->all();

        return Inertia::render('scans/Create', [
            'recentDrafts' => $recentDrafts,
            'executionMode' => (string) config('ocr.execution_mode', 'queue'),
            'driver' => (string) config('ocr.driver', 'fake'),
        ]);
    }

    public function store(StoreOcrScanRequest $request, OcrScanService $service): RedirectResponse
    {
        $files = $request->file('photos', []);
        $fileList = is_array($files) ? $files : [];

        $scan = $service->createAndProcess(
            files: $fileList,
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()->route('scans.show', ['ocrScan' => $scan->id]);
    }

    public function show(
        Request $request,
        OcrScan $ocrScan,
        OcrScanService $service,
        CategorySuggestionService $suggestionService,
    ): Response|JsonResponse {
        Gate::authorize('view', $ocrScan);

        $ocrScan->load([
            'attachments',
            'confirmedTransaction:id,trx_date,amount,description',
        ]);

        $scanPayload = $this->formatScanPayload($ocrScan);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['scan' => $scanPayload]);
        }

        $initialHashDuplicates = $ocrScan->isReviewable()
            ? $service->checkWarningsForScan($ocrScan, [])['duplicates']
            : [];

        $categorySuggestions = [];
        if ($ocrScan->isReviewable() && $ocrScan->engine !== 'manual') {
            $resultData = is_array($ocrScan->result_json) ? $ocrScan->result_json : [];
            $categorySuggestions = $suggestionService->suggestAll(
                vendor: isset($resultData['vendor']) && is_string($resultData['vendor']) ? $resultData['vendor'] : null,
                items: is_array($resultData['items'] ?? null) ? $resultData['items'] : [],
                rawText: $ocrScan->raw_text,
            );
        }

        return Inertia::render('scans/Show', [
            'scan' => $scanPayload,
            'accounts' => $this->accountOptions(),
            'categories' => $this->expenseCategoryOptions(),
            'fundSources' => $this->fundSourceOptions(),
            'receiptTypes' => array_map(fn (ReceiptType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ], ReceiptType::cases()),
            'confidenceThreshold' => (float) config('ocr.confidence_threshold', 0.75),
            'initialHashDuplicates' => $initialHashDuplicates,
            'categorySuggestions' => $categorySuggestions,
            'defaultDate' => CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d'),
        ]);
    }

    public function checkWarnings(Request $request, OcrScan $ocrScan, OcrScanService $service): JsonResponse
    {
        Gate::authorize('confirm', $ocrScan);

        $warnings = $service->checkWarningsForScan(
            scan: $ocrScan,
            payload: $request->only(['trx_date', 'account_id', 'amount', 'counterparty']),
        );

        return response()->json($warnings);
    }

    public function confirm(
        ConfirmOcrScanRequest $request,
        OcrScan $ocrScan,
        OcrScanService $service,
    ): RedirectResponse {
        $transaction = $service->confirm(
            scan: $ocrScan,
            data: $request->validated(),
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('transactions.show', ['transaction' => $transaction->id])
            ->with('success', 'Draf kuitansi OCR berhasil dikonfirmasi dan dicatat ke Buku Kas.');
    }

    public function destroy(Request $request, OcrScan $ocrScan, OcrScanService $service): RedirectResponse
    {
        Gate::authorize('delete', $ocrScan);

        $service->discard($ocrScan, $request->user(), $request->ip());

        return redirect()
            ->route('scans.create')
            ->with('success', 'Draf scan OCR beserta berkas fotonya berhasil dibuang.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatScanPayload(OcrScan $scan): array
    {
        return [
            'id' => $scan->id,
            'status' => $scan->status instanceof OcrScanStatus ? $scan->status->value : (string) $scan->status,
            'status_label' => $scan->status instanceof OcrScanStatus ? $scan->status->label() : (string) $scan->status,
            'engine' => $scan->engine,
            'engine_version' => $scan->engine_version,
            'receipt_type' => $scan->receipt_type?->value,
            'is_handwritten' => $scan->is_handwritten,
            'raw_text' => $scan->raw_text,
            'result_json' => $scan->result_json,
            'confidence_json' => $scan->confidence_json,
            'processing_ms' => $scan->processing_ms,
            'error' => $scan->error,
            'confirmed_transaction_id' => $scan->confirmed_transaction_id,
            'created_at' => $scan->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'attachments' => $scan->attachments->map(fn ($att): array => [
                'id' => $att->id,
                'original_name' => $att->original_name,
                'mime' => $att->mime,
                'size' => $att->size,
                'sha256' => $att->sha256,
                'sort_order' => $att->sort_order,
                'url' => route('attachments.show', ['attachment' => $att->id]),
                'download_url' => route('attachments.show', ['attachment' => $att->id, 'download' => 1]),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function accountOptions(): array
    {
        return Account::query()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Account $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'opening_date' => $account->opening_date->format('Y-m-d'),
                'is_active' => $account->is_active,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function expenseCategoryOptions(): array
    {
        return Category::query()
            ->where('is_active', true)
            ->where('type', CategoryType::Out->value)
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
                'keywords' => $category->keywords,
                'is_active' => $category->is_active,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fundSourceOptions(): array
    {
        return FundSource::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (FundSource $source): array => [
                'id' => $source->id,
                'name' => $source->name,
                'is_active' => $source->is_active,
            ])
            ->all();
    }
}
