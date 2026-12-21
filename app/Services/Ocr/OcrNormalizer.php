<?php

namespace App\Services\Ocr;

use App\Enums\ReceiptType;
use Illuminate\Support\Str;

/**
 * FR-OCR-04, FR-OCR-05, FR-OCR-06, FR-OCR-16: Normalisasi angka Rupiah, tanggal Indonesia,
 * sinkronisasi receipt_type/is_handwritten, validasi kata kunci, dan deteksi keyakinan rendah.
 */
class OcrNormalizer
{
    /**
     * @var array<string, int>
     */
    private const MONTH_MAP = [
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'february' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agt' => 8, 'agu' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
        'nov' => 11, 'november' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    ];

    /**
     * @var array<int, string>
     */
    private const RECEIPT_KEYWORDS = [
        'total',
        'tunai',
        'jumlah',
        'bayar',
        'subtotal',
        'grand total',
        'kembali',
        'rp',
        'nominal',
        'transfer',
        'berhasil',
        'lunas',
        'nota',
        'kuitansi',
        'kwitansi',
        'struk',
    ];

    public function normalize(OcrResult $raw, float $confidenceThreshold = 0.75): OcrResult
    {
        $date = $this->normalizeDate($raw->rawDate ?? $raw->date);
        $total = $this->normalizeRupiah($raw->rawTotal ?? $raw->total);
        $vendor = $this->normalizeVendor($raw->vendor);

        $receiptType = $raw->receiptType;
        if ($raw->isHandwritten && $receiptType === null) {
            $receiptType = ReceiptType::TulisTangan;
        }
        $isHandwritten = $raw->isHandwritten || ($receiptType === ReceiptType::TulisTangan);

        $rawText = $raw->rawText !== null ? trim($raw->rawText) : null;
        $hasKeywords = $raw->hasReceiptKeywords || ($rawText !== null && $this->hasReceiptKeywords($rawText));
        $keywordWarning = $raw->engine !== 'manual' && ! $isHandwritten && ! $hasKeywords;

        $confidence = [
            'date' => $date === null ? 0.0 : $this->clampConfidence($raw->confidence['date'] ?? 0.0),
            'total' => $total === null ? 0.0 : $this->clampConfidence($raw->confidence['total'] ?? 0.0),
            'vendor' => $vendor === null ? 0.0 : $this->clampConfidence($raw->confidence['vendor'] ?? 0.0),
        ];

        $lowConfidenceFields = [];
        if ($raw->engine !== 'manual') {
            $normalizedValues = [
                'date' => $date,
                'total' => $total,
                'vendor' => $vendor,
            ];

            foreach ($normalizedValues as $field => $value) {
                if ($value === null || $confidence[$field] < $confidenceThreshold) {
                    $lowConfidenceFields[] = $field;
                }
            }
        }

        $suggestManual = $raw->engine === 'manual'
            || $isHandwritten
            || count($lowConfidenceFields) >= 2
            || $keywordWarning;

        $items = $this->normalizeItems($raw->items);
        $subtotal = $this->normalizeNonNegativeRupiah($raw->rawSubtotal ?? $raw->subtotal);
        $discount = $this->normalizeNonNegativeRupiah($raw->rawDiscount ?? $raw->discount, allowLeadingMinus: true);
        $tax = $this->normalizeNonNegativeRupiah($raw->rawTax ?? $raw->tax);

        if ($subtotal === null && $items !== []) {
            $sum = 0;
            $hasAnySubtotal = false;
            foreach ($items as $item) {
                if ($item['subtotal'] !== null) {
                    $sum += $item['subtotal'];
                    $hasAnySubtotal = true;
                }
            }
            if ($hasAnySubtotal && $sum > 0) {
                $subtotal = $sum;
            }
        }

        return new OcrResult(
            date: $date,
            total: $total,
            vendor: $vendor,
            receiptType: $receiptType,
            isHandwritten: $isHandwritten,
            hasReceiptKeywords: $hasKeywords,
            rawText: $rawText,
            confidence: $confidence,
            engine: $raw->engine,
            engineVersion: $raw->engineVersion,
            items: $items,
            rawDate: $raw->rawDate ?? $raw->date,
            rawTotal: $raw->rawTotal ?? $raw->total,
            notes: $raw->notes !== null ? trim($raw->notes) : null,
            lowConfidenceFields: $lowConfidenceFields,
            keywordWarning: $keywordWarning,
            suggestManual: $suggestManual,
            subtotal: $subtotal,
            discount: $discount,
            tax: $tax,
            rawSubtotal: $raw->rawSubtotal ?? $raw->subtotal,
            rawDiscount: $raw->rawDiscount ?? $raw->discount,
            rawTax: $raw->rawTax ?? $raw->tax,
        );
    }

    /**
     * FR-OCR-12: Normalisasi nominal Rupiah non-negatif (>= 0) untuk subtotal, diskon, pajak, dan harga item.
     */
    public function normalizeNonNegativeRupiah(int|float|string|null $value, bool $allowLeadingMinus = false): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            if ($value < 0) {
                return $allowLeadingMinus ? abs($value) : null;
            }

            return $value;
        }

        if (is_float($value)) {
            if (! is_finite($value)) {
                return null;
            }
            $rounded = (int) round($value);
            if ($rounded < 0) {
                return $allowLeadingMinus ? abs($rounded) : null;
            }

            return $rounded;
        }

        $text = trim($value);
        if ($text === '') {
            return null;
        }

        $hasMinus = str_starts_with($text, '-');
        if ($hasMinus) {
            if (! $allowLeadingMinus) {
                return null;
            }
            $text = ltrim($text, "-\t ");
        }

        $cleaned = preg_replace('/^(?:rp\.?|idr)\s*/iu', '', $text) ?? $text;
        $cleaned = preg_replace('/,\s*-$/u', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s+/u', '', $cleaned) ?? $cleaned;

        if (preg_match('/^(.+)[.,](\d{2})$/', $cleaned, $matches) === 1) {
            $integerPart = $matches[1];
            $digitsOnly = preg_replace('/\D/', '', $integerPart) ?? '';
            if ($digitsOnly !== '') {
                return (int) $digitsOnly;
            }
        }

        $digits = preg_replace('/\D/', '', $cleaned) ?? '';
        if ($digits === '') {
            return null;
        }

        return (int) $digits;
    }

    /**
     * FR-OCR-12: Normalisasi daftar item rinci kuitansi (maks 50 item).
     *
     * @param  array<int, mixed>  $rawItems
     * @return array<int, array{name: string, qty: int|float, unit_price: int|null, subtotal: int|null}>
     */
    public function normalizeItems(array $rawItems): array
    {
        $normalized = [];

        foreach ($rawItems as $rawItem) {
            if (count($normalized) >= 50) {
                break;
            }

            if (! is_array($rawItem)) {
                continue;
            }

            $rawName = isset($rawItem['name']) && is_string($rawItem['name']) ? $rawItem['name'] : '';
            $name = Str::limit(trim((string) preg_replace('/\s+/u', ' ', $rawName)), 160, '');
            if ($name === '') {
                continue;
            }

            $qty = 1;
            if (isset($rawItem['qty']) && is_numeric($rawItem['qty'])) {
                $numericQty = (float) $rawItem['qty'];
                if (is_finite($numericQty) && $numericQty > 0) {
                    $qty = fmod($numericQty, 1.0) === 0.0 ? (int) $numericQty : round($numericQty, 2);
                }
            }

            $unitPrice = $this->normalizeNonNegativeRupiah($rawItem['unit_price'] ?? null);
            $subtotal = $this->normalizeNonNegativeRupiah($rawItem['subtotal'] ?? null);

            if ($subtotal === null && $unitPrice !== null) {
                $subtotal = (int) round($qty * $unitPrice);
            }

            $normalized[] = [
                'name' => $name,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];
        }

        return $normalized;
    }

    /**
     * Normalisasi nominal Rupiah menjadi bilangan bulat > 0 (BR-01, FR-OCR-04).
     */
    public function normalizeRupiah(int|float|string|null $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_float($value)) {
            if (! is_finite($value)) {
                return null;
            }
            $rounded = (int) round($value);

            return $rounded > 0 ? $rounded : null;
        }

        $text = trim($value);
        if ($text === '') {
            return null;
        }

        // Hapus tanda minus di awal bila eksplisit negatif agar tidak salah menjadi positif.
        if (str_starts_with($text, '-')) {
            return null;
        }

        $cleaned = preg_replace('/^(?:rp\.?|idr)\s*/iu', '', $text) ?? $text;
        $cleaned = preg_replace('/,\s*-$/u', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s+/u', '', $cleaned) ?? $cleaned;

        // Buang desimal .00 atau ,00 di akhir (mis. "150.000,00", "150,000.00", "150000.00").
        if (preg_match('/^(.+)[.,](\d{2})$/', $cleaned, $matches) === 1) {
            $integerPart = $matches[1];
            $fractionPart = $matches[2];
            if ($fractionPart === '00' || strlen($integerPart) > 0) {
                $digitsOnly = preg_replace('/\D/', '', $integerPart) ?? '';
                if ($digitsOnly !== '' && (int) $digitsOnly > 0) {
                    // Pastikan format ribuan tidak ikut terpotong (mis. "150.000" punya 3 digit, bukan 2).
                    return (int) $digitsOnly;
                }
            }
        }

        $digits = preg_replace('/\D/', '', $cleaned) ?? '';
        if ($digits === '') {
            return null;
        }

        $parsed = (int) $digits;

        return $parsed > 0 ? $parsed : null;
    }

    /**
     * Normalisasi berbagai format tanggal Indonesia/ISO ke `YYYY-MM-DD`.
     */
    public function normalizeDate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if ($text === '') {
            return null;
        }

        // Format ISO: YYYY-MM-DD (boleh diikuti waktu)
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})(?:\b|T|\s)/', $text, $m) === 1) {
            return $this->formatValidDate((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        // Format lokal numerik: DD/MM/YYYY, DD-MM-YYYY, DD.MM.YYYY, DD/MM/YY
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2}|\d{4})$/', $text, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];

            return $this->formatValidDate($year, $month, $day);
        }

        // Format nama bulan Indonesia/Inggris: "25 Des 2026", "5 Januari 2026", "25-Agustus-26"
        if (preg_match('/^(\d{1,2})[\s\-\/]+([a-zA-Z]+)\.?(?:[\s\-\/,]+)(\d{2}|\d{4})$/u', $text, $m) === 1) {
            $day = (int) $m[1];
            $monthKey = mb_strtolower($m[2]);
            $year = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];

            if (! isset(self::MONTH_MAP[$monthKey])) {
                return null;
            }

            return $this->formatValidDate($year, self::MONTH_MAP[$monthKey], $day);
        }

        return null;
    }

    public function normalizeVendor(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $collapsed = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if ($collapsed === '') {
            return null;
        }

        return Str::limit($collapsed, 150, '');
    }

    public function hasReceiptKeywords(string $rawText): bool
    {
        $lower = mb_strtolower($rawText);
        if ($lower === '') {
            return false;
        }

        foreach (self::RECEIPT_KEYWORDS as $keyword) {
            if ($keyword === 'rp') {
                if (preg_match('/(?:^|[^a-z])rp(?:\.?[\s\d]|$)/u', $lower) === 1) {
                    return true;
                }
            } elseif (str_contains($keyword, ' ')) {
                if (str_contains($lower, $keyword)) {
                    return true;
                }
            } elseif (preg_match('/\b'.preg_quote($keyword, '/').'\b/u', $lower) === 1) {
                return true;
            }
        }

        return false;
    }

    private function formatValidDate(int $year, int $month, int $day): ?string
    {
        if ($year < 2000 || $year > 2100) {
            return null;
        }

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private function clampConfidence(float|int|string $value): float
    {
        $float = is_numeric($value) ? (float) $value : 0.0;
        if (! is_finite($float)) {
            return 0.0;
        }

        return round(min(1.0, max(0.0, $float)), 4);
    }
}
