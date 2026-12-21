<?php

namespace App\Services\Ocr;

use App\Enums\ReceiptType;

/**
 * Data transfer object hasil ekstraksi dan normalisasi OCR (SRS Bagian 7.3).
 */
readonly class OcrResult
{
    /**
     * @param  array{date: float, total: float, vendor: float}  $confidence
     * @param  array<int, array{name: string, qty: int|float, unit_price: int|null, subtotal: int|null}|array<string, mixed>>  $items
     * @param  array<int, string>  $lowConfidenceFields
     */
    public function __construct(
        public ?string $date,
        public ?int $total,
        public ?string $vendor,
        public ?ReceiptType $receiptType,
        public bool $isHandwritten,
        public bool $hasReceiptKeywords,
        public ?string $rawText,
        public array $confidence,
        public string $engine,
        public ?string $engineVersion = null,
        public array $items = [],
        public ?string $rawDate = null,
        public int|float|string|null $rawTotal = null,
        public ?string $notes = null,
        public array $lowConfidenceFields = [],
        public bool $keywordWarning = false,
        public bool $suggestManual = false,
        public ?int $subtotal = null,
        public ?int $discount = null,
        public ?int $tax = null,
        public int|float|string|null $rawSubtotal = null,
        public int|float|string|null $rawDiscount = null,
        public int|float|string|null $rawTax = null,
    ) {}

    /**
     * Representasi terstruktur untuk kolom `ocr_scans.result_json`.
     *
     * @return array<string, mixed>
     */
    public function toResultArray(): array
    {
        return [
            'date' => $this->date,
            'total' => $this->total,
            'vendor' => $this->vendor,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'receipt_type' => $this->receiptType?->value,
            'is_handwritten' => $this->isHandwritten,
            'has_receipt_keywords' => $this->hasReceiptKeywords,
            'low_confidence_fields' => $this->lowConfidenceFields,
            'keyword_warning' => $this->keywordWarning,
            'suggest_manual' => $this->suggestManual,
            'notes' => $this->notes,
            'items' => $this->items,
        ];
    }
}
