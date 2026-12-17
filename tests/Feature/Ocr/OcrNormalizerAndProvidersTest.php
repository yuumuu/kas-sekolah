<?php

use App\Enums\ReceiptType;
use App\Services\Ocr\Exceptions\OcrProviderException;
use App\Services\Ocr\FakeOcrProvider;
use App\Services\Ocr\GeminiOcrProvider;
use App\Services\Ocr\ManualOcrProvider;
use App\Services\Ocr\OcrNormalizer;
use App\Services\Ocr\OcrResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function createTempPng(string $prefix = 'struk'): string
{
    $image = imagecreatetruecolor(80, 60);
    $bg = imagecolorallocate($image, 255, 255, 255);
    imagefilledrectangle($image, 0, 0, 80, 60, $bg);
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$prefix.'_'.uniqid().'.png';
    imagepng($image, $path);
    imagedestroy($image);

    return $path;
}

test('FR-OCR-04: OcrNormalizer menormalisasi format Rupiah, tanggal Indonesia, dan nama toko', function () {
    $normalizer = app(OcrNormalizer::class);

    // Rupiah
    expect($normalizer->normalizeRupiah(150000))->toBe(150000);
    expect($normalizer->normalizeRupiah(150000.0))->toBe(150000);
    expect($normalizer->normalizeRupiah('Rp 150.000,-'))->toBe(150000);
    expect($normalizer->normalizeRupiah('Rp1.250.000'))->toBe(1250000);
    expect($normalizer->normalizeRupiah('150.000,00'))->toBe(150000);
    expect($normalizer->normalizeRupiah('150,000.00'))->toBe(150000);
    expect($normalizer->normalizeRupiah('150000.00'))->toBe(150000);
    expect($normalizer->normalizeRupiah('1.250'))->toBe(1250);
    expect($normalizer->normalizeRupiah(0))->toBeNull();
    expect($normalizer->normalizeRupiah(-5000))->toBeNull();
    expect($normalizer->normalizeRupiah('-5000'))->toBeNull();
    expect($normalizer->normalizeRupiah('abc'))->toBeNull();

    // Tanggal Indonesia & ISO
    expect($normalizer->normalizeDate('2026-12-25'))->toBe('2026-12-25');
    expect($normalizer->normalizeDate('25/12/2026'))->toBe('2026-12-25');
    expect($normalizer->normalizeDate('25-12-26'))->toBe('2026-12-25');
    expect($normalizer->normalizeDate('25 Des 2026'))->toBe('2026-12-25');
    expect($normalizer->normalizeDate('5 Januari 2026'))->toBe('2026-01-05');
    expect($normalizer->normalizeDate('17 Agu 2026'))->toBe('2026-08-17');
    expect($normalizer->normalizeDate('31/02/2026'))->toBeNull();
    expect($normalizer->normalizeDate('bukan tanggal'))->toBeNull();

    // Nama toko
    expect($normalizer->normalizeVendor('  Toko   ATK   Harapan  '))->toBe('Toko ATK Harapan');
    expect($normalizer->normalizeVendor('   '))->toBeNull();
});

test('FR-OCR-05, FR-OCR-06 & FR-OCR-16: ambang keyakinan, peringatan kata kunci, dan sinkronisasi tulis tangan', function () {
    $normalizer = app(OcrNormalizer::class);

    // Tulis tangan: peringatan kata kunci tidak diberlakukan (FR-OCR-06), suggest_manual true (FR-OCR-16)
    $handwrittenRaw = new OcrResult(
        date: '25 Des 2026',
        total: null,
        vendor: 'Warung Bu Sari',
        receiptType: null,
        isHandwritten: true,
        hasReceiptKeywords: false,
        rawText: 'Snack rapat guru',
        confidence: ['date' => 0.80, 'total' => 0.45, 'vendor' => 0.78],
        engine: 'gemini',
        engineVersion: 'gemini-2.5-flash',
        rawDate: '25 Des 2026',
        rawTotal: 'Rp 85.000,-',
    );
    $handwritten = $normalizer->normalize($handwrittenRaw, 0.75);

    expect($handwritten->receiptType)->toBe(ReceiptType::TulisTangan);
    expect($handwritten->isHandwritten)->toBeTrue();
    expect($handwritten->date)->toBe('2026-12-25');
    expect($handwritten->total)->toBe(85000);
    expect($handwritten->keywordWarning)->toBeFalse();
    expect($handwritten->lowConfidenceFields)->toBe(['total']);
    expect($handwritten->suggestManual)->toBeTrue();

    // Dokumen cetak tanpa kata kunci: keywordWarning true
    $noKeywordRaw = new OcrResult(
        date: '2026-12-25',
        total: 120000,
        vendor: 'Dokumen Umum',
        receiptType: ReceiptType::Lainnya,
        isHandwritten: false,
        hasReceiptKeywords: false,
        rawText: 'Catatan biasa tanpa keterangan pembayaran',
        confidence: ['date' => 0.90, 'total' => 0.90, 'vendor' => 0.90],
        engine: 'gemini',
        engineVersion: 'gemini-2.5-flash',
    );
    $noKeyword = $normalizer->normalize($noKeywordRaw, 0.75);

    expect($noKeyword->keywordWarning)->toBeTrue();
    expect($noKeyword->suggestManual)->toBeTrue();
    expect($noKeyword->lowConfidenceFields)->toBe([]);

    // Raw text berisi "Rp150.000" terdeteksi memiliki kata kunci
    expect($normalizer->hasReceiptKeywords('Pembayaran Rp150.000'))->toBeTrue();

    // Nilai gagal dinormalisasi menurunkan keyakinan ke 0.0 dan masuk lowConfidenceFields
    $invalidRaw = new OcrResult(
        date: '31/02/2026',
        total: null,
        vendor: 'Toko',
        receiptType: ReceiptType::Struk,
        isHandwritten: false,
        hasReceiptKeywords: true,
        rawText: 'TOTAL',
        confidence: ['date' => 0.95, 'total' => 0.95, 'vendor' => 0.90],
        engine: 'gemini',
        engineVersion: 'gemini-2.5-flash',
    );
    $invalid = $normalizer->normalize($invalidRaw, 0.75);

    expect($invalid->date)->toBeNull();
    expect($invalid->confidence['date'])->toBe(0.0);
    expect($invalid->lowConfidenceFields)->toContain('date', 'total');
});

test('ManualOcrProvider & FakeOcrProvider menghasilkan keluaran deterministik', function () {
    $manual = app(ManualOcrProvider::class)->extract([]);
    expect($manual->engine)->toBe('manual');
    expect($manual->total)->toBeNull();
    expect($manual->suggestManual)->toBeTrue();

    $fake = app(FakeOcrProvider::class);
    $normalFile = createTempPng('struk_atk');
    $tulisFile = createTempPng('tulis_tangan_nota');
    $lowConfFile = createTempPng('lowconf_nota');
    $failFile = createTempPng('fail_nota');

    try {
        $normalRes = $fake->extract([$normalFile]);
        expect($normalRes->engine)->toBe('fake');
        expect($normalRes->total)->toBe(150000);
        expect($normalRes->receiptType)->toBe(ReceiptType::Struk);

        $tulisRes = $fake->extract([$tulisFile]);
        expect($tulisRes->isHandwritten)->toBeTrue();
        expect($tulisRes->receiptType)->toBe(ReceiptType::TulisTangan);

        $lowConfRes = $fake->extract([$lowConfFile]);
        expect($lowConfRes->confidence['total'])->toBeLessThan(0.75);

        expect(fn () => $fake->extract([$failFile]))->toThrow(OcrProviderException::class);
    } finally {
        @unlink($normalFile);
        @unlink($tulisFile);
        @unlink($lowConfFile);
        @unlink($failFile);
    }
});

test('ADR-005, NFR-02 & NFR-05: GeminiOcrProvider membaca model dari config, kirim multi-foto tanpa identitas, dan tahan gagal', function () {
    Http::preventStrayRequests();

    $fakeSecret = 'sk-test-secret-do-not-leak-999';
    config()->set('ocr.gemini.api_key', $fakeSecret);
    config()->set('ocr.gemini.model', 'gemini-custom-test-model');
    config()->set('ocr.gemini.timeout', 20);
    config()->set('ocr.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'date' => '2026-12-20',
                                    'total' => 275000,
                                    'vendor' => 'CV Sumber Ilmu',
                                    'receipt_type' => 'nota_cetak',
                                    'is_handwritten' => false,
                                    'has_receipt_keywords' => true,
                                    'raw_text' => 'TOTAL Rp 275.000',
                                    'notes' => null,
                                    'confidence' => [
                                        'date' => 0.92,
                                        'total' => 0.95,
                                        'vendor' => 0.89,
                                    ],
                                ]),
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $p1 = createTempPng('part1');
    $p2 = createTempPng('part2');
    $p3 = createTempPng('part3');

    try {
        $result = app(GeminiOcrProvider::class)->extract([$p1, $p2, $p3]);

        expect($result->engine)->toBe('gemini');
        expect($result->engineVersion)->toBe('gemini-custom-test-model');
        expect($result->total)->toBe(275000);
        expect($result->date)->toBe('2026-12-20');
        expect($result->vendor)->toBe('CV Sumber Ilmu');
        expect($result->receiptType)->toBe(ReceiptType::NotaCetak);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($fakeSecret): bool {
            $body = $request->body();
            $data = $request->data();
            $parts = $data['contents'][0]['parts'] ?? [];
            $inlineParts = array_filter($parts, fn ($part) => isset($part['inline_data']));

            return str_contains($request->url(), 'gemini-custom-test-model:generateContent')
                && ! str_contains($request->url(), $fakeSecret)
                && $request->header('x-goog-api-key') === [$fakeSecret]
                && count($inlineParts) === 3
                && ! str_contains($body, 'bendahara@sekolah.sch.id');
        });
    } finally {
        @unlink($p1);
        @unlink($p2);
        @unlink($p3);
    }
});

test('NFR-02 & NFR-05: GeminiOcrProvider menangani timeout tanpa membocorkan API key', function () {
    Http::preventStrayRequests();

    $fakeSecret = 'sk-test-timeout-secret-111';
    config()->set('ocr.gemini.api_key', $fakeSecret);
    config()->set('ocr.gemini.model', 'gemini-2.5-flash');
    config()->set('ocr.gemini.timeout', 15);

    Http::fake([
        'generativelanguage.googleapis.com/*' => fn () => throw new ConnectionException("Timeout with key {$fakeSecret}"),
    ]);

    $p1 = createTempPng('timeout_receipt');

    try {
        app(GeminiOcrProvider::class)->extract([$p1]);
        $this->fail('Seharusnya melempar OcrProviderException saat timeout.');
    } catch (OcrProviderException $e) {
        expect($e->getMessage())->not->toContain($fakeSecret);
        expect($e->getMessage())->toContain('batas waktu');
    } finally {
        @unlink($p1);
    }
});

test('NFR-02 & NFR-05: GeminiOcrProvider menangani HTTP 500 tanpa membocorkan API key', function () {
    Http::preventStrayRequests();

    $fakeSecret = 'sk-test-http500-secret-222';
    config()->set('ocr.gemini.api_key', $fakeSecret);
    config()->set('ocr.gemini.model', 'gemini-2.5-flash');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => $fakeSecret]], 500),
    ]);

    $p1 = createTempPng('server_error_receipt');

    try {
        app(GeminiOcrProvider::class)->extract([$p1]);
        $this->fail('Seharusnya melempar OcrProviderException saat HTTP 500.');
    } catch (OcrProviderException $e) {
        expect($e->getMessage())->not->toContain($fakeSecret);
        expect($e->getMessage())->toContain('gangguan sementara');
    } finally {
        @unlink($p1);
    }
});
