<?php

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\CategoryType;
use App\Enums\ReceiptType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ocr\CategorySuggestionService;
use App\Services\Ocr\FakeOcrProvider;
use App\Services\Ocr\GeminiOcrProvider;
use App\Services\Ocr\OcrNormalizer;
use App\Services\Ocr\OcrResult;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('private_proofs');
    AppSetting::query()->firstOrCreate(
        ['id' => 1],
        [
            'receipt_required_threshold' => 100000,
            'max_upload_size_mb' => 10,
            'max_scan_photos' => 5,
            'cash_negative_policy' => CashNegativePolicy::Warn,
            'allow_future_transaction_date' => false,
            'ocr_enabled' => true,
            'ocr_draft_retention_days' => 14,
        ],
    );
    config()->set('ocr.driver', 'fake');
    config()->set('ocr.execution_mode', 'sync');
});

function makeTempTestPng(string $prefix = 'f2m2'): string
{
    $image = imagecreatetruecolor(80, 60);
    $bg = imagecolorallocate($image, 255, 255, 255);
    imagefilledrectangle($image, 0, 0, 80, 60, $bg);
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$prefix.'_'.uniqid().'.png';
    imagepng($image, $path);
    imagedestroy($image);

    return $path;
}

test('FR-OCR-12: OcrNormalizer menormalisasi item rinci, subtotal turunan, diskon negatif, dan pajak nol/positif', function () {
    $normalizer = app(OcrNormalizer::class);

    expect($normalizer->normalizeNonNegativeRupiah(0))->toBe(0);
    expect($normalizer->normalizeNonNegativeRupiah('Rp 0,-'))->toBe(0);
    expect($normalizer->normalizeNonNegativeRupiah('-Rp 10.000', allowLeadingMinus: true))->toBe(10000);
    expect($normalizer->normalizeNonNegativeRupiah('-Rp 10.000', allowLeadingMinus: false))->toBeNull();
    expect($normalizer->normalizeNonNegativeRupiah('150.000,00'))->toBe(150000);
    expect($normalizer->normalizeNonNegativeRupiah('abc'))->toBeNull();

    // Perilaku normalizeRupiah lama tetap ketat (> 0)
    expect($normalizer->normalizeRupiah(0))->toBeNull();
    expect($normalizer->normalizeRupiah(-5000))->toBeNull();

    $raw = new OcrResult(
        date: '2026-12-26',
        total: 121000,
        vendor: 'Toko Alat Tulis',
        receiptType: ReceiptType::NotaCetak,
        isHandwritten: false,
        hasReceiptKeywords: true,
        rawText: 'TOTAL Rp 121.000',
        confidence: ['date' => 0.9, 'total' => 0.9, 'vendor' => 0.9],
        engine: 'gemini',
        engineVersion: 'gemini-2.5-flash',
        items: [
            ['name' => '  Kertas   HVS A4 ', 'qty' => 2, 'unit_price' => 'Rp 50.000'], // subtotal dihitung otomatis 100.000
            ['name' => 'Spidol', 'qty' => 1.5, 'unit_price' => 10000, 'subtotal' => 20000],
            ['name' => '   ', 'qty' => 1, 'unit_price' => 5000], // nama kosong dibuang
            'invalid-element', // bukan array dibuang
        ],
        rawSubtotal: null, // harus diturunkan dari jumlah item = 120.000
        rawDiscount: '-Rp 10.000',
        rawTax: 'Rp 11.000',
    );

    $normalized = $normalizer->normalize($raw, 0.75);

    expect($normalized->items)->toHaveCount(2);
    expect($normalized->items[0])->toBe([
        'name' => 'Kertas HVS A4',
        'qty' => 2,
        'unit_price' => 50000,
        'subtotal' => 100000,
    ]);
    expect($normalized->items[1])->toBe([
        'name' => 'Spidol',
        'qty' => 1.5,
        'unit_price' => 10000,
        'subtotal' => 20000,
    ]);
    expect($normalized->subtotal)->toBe(120000);
    expect($normalized->discount)->toBe(10000);
    expect($normalized->tax)->toBe(11000);

    $arr = $normalized->toResultArray();
    expect($arr['subtotal'])->toBe(120000);
    expect($arr['discount'])->toBe(10000);
    expect($arr['tax'])->toBe(11000);
    expect($arr['items'])->toHaveCount(2);
});

test('FR-OCR-12: GeminiOcrProvider mengirim skema items/subtotal/discount/tax dan mem-parsing responsnya', function () {
    Http::preventStrayRequests();
    config()->set('ocr.gemini.api_key', 'sk-test-items-key-123');
    config()->set('ocr.gemini.model', 'gemini-2.5-flash');
    config()->set('ocr.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'date' => '2026-12-26',
                                    'total' => 210900,
                                    'vendor' => 'CV Nusantara Elektronik',
                                    'subtotal' => 200000,
                                    'discount' => 10000,
                                    'tax' => 20900,
                                    'items' => [
                                        ['name' => 'Mouse Wireless', 'qty' => 2, 'unit_price' => 75000, 'subtotal' => 150000],
                                        ['name' => 'Kabel HDMI 2m', 'qty' => 1, 'unit_price' => 50000, 'subtotal' => 50000],
                                    ],
                                    'receipt_type' => 'nota_cetak',
                                    'is_handwritten' => false,
                                    'has_receipt_keywords' => true,
                                    'raw_text' => 'Subtotal 200000 Diskon 10000 PPN 20900 Total 210900',
                                    'notes' => null,
                                    'confidence' => ['date' => 0.92, 'total' => 0.96, 'vendor' => 0.9],
                                ]),
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $p1 = makeTempTestPng('gemini_items');

    try {
        $result = app(GeminiOcrProvider::class)->extract([$p1]);

        expect($result->subtotal)->toBe(200000);
        expect($result->discount)->toBe(10000);
        expect($result->tax)->toBe(20900);
        expect($result->items)->toHaveCount(2);

        Http::assertSent(function (Request $request): bool {
            $props = $request->data()['generationConfig']['responseSchema']['properties'] ?? [];

            return isset($props['items'], $props['subtotal'], $props['discount'], $props['tax'])
                && $props['items']['type'] === 'ARRAY';
        });
    } finally {
        @unlink($p1);
    }
});

test('FR-OCR-12: FakeOcrProvider menghasilkan rincian item dan pajak untuk default serta fixture nota_pajak', function () {
    $fake = app(FakeOcrProvider::class);
    $defaultFile = makeTempTestPng('struk_biasa');
    $taxFile = makeTempTestPng('nota_pajak');

    try {
        $defaultRes = $fake->extract([$defaultFile]);
        expect($defaultRes->items)->toHaveCount(2);
        expect($defaultRes->subtotal)->toBe(160000);
        expect($defaultRes->discount)->toBe(10000);
        expect($defaultRes->tax)->toBe(0);

        $taxRes = $fake->extract([$taxFile]);
        expect($taxRes->vendor)->toBe('CV Nusantara Elektronik');
        expect($taxRes->items)->toHaveCount(2);
        expect($taxRes->subtotal)->toBe(200000);
        expect($taxRes->discount)->toBe(10000);
        expect($taxRes->tax)->toBe(20900);
        expect($taxRes->total)->toBe(210900);
    } finally {
        @unlink($defaultFile);
        @unlink($taxFile);
    }
});

test('FR-OCR-13: CategorySuggestionService memakai bobot, batas kata pendek, dan mengabaikan kategori nonaktif', function () {
    $atk = Category::factory()->expense()->create([
        'name' => 'ATK & Perlengkapan',
        'keywords' => 'atk, kertas, hvs, spidol',
        'is_active' => true,
    ]);
    $konsumsi = Category::factory()->expense()->create([
        'name' => 'Konsumsi Rapat',
        'keywords' => 'snack, katering, warung',
        'is_active' => true,
    ]);
    Category::factory()->expense()->create([
        'name' => 'Kategori Nonaktif',
        'keywords' => 'atk, kertas',
        'is_active' => false,
    ]);

    $service = app(CategorySuggestionService::class);

    // Vendor mengandung kata kunci "atk" (bobot 3) + item "kertas" (bobot 2) = skor tinggi
    $top = $service->suggestAll(
        vendor: 'Toko ATK Harapan',
        items: [['name' => 'Kertas HVS A4'], ['name' => 'Spidol']],
        rawText: 'Snack gratis',
    );

    expect($top)->not->toBeEmpty();
    expect($top[0]['category_id'])->toBe($atk->id);
    expect($top[0]['confidence'])->toBe('high');
    expect($top[0]['matched_keywords'])->toContain('atk', 'kertas', 'hvs', 'spidol');
    expect($top[1]['category_id'])->toBe($konsumsi->id);

    // Batas kata pendek: "atk" tidak boleh cocok di dalam kata "catatan"
    $noFalsePositive = $service->suggestAll(
        vendor: 'Catatan Harian',
        items: [['name' => 'Dokumen arsip']],
    );
    expect($noFalsePositive)->toBe([]);
});

test('FR-OCR-12 & FR-OCR-13: pengaturan keywords kategori, saran di halaman scan, dan ocrBreakdown di detail transaksi', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 2000000, 'opening_date' => '2026-01-01']);
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    // Tambah kategori dengan kata kunci belum dinormalisasi melalui CategoryController
    $this->actingAs($bendahara)->post('/pengaturan/kategori', [
        'name' => 'ATK & Perlengkapan',
        'type' => CategoryType::Out->value,
        'keywords' => ' ATK,  Kertas , atk,  Spidol  ',
        'is_active' => true,
    ])->assertRedirect();

    $atkCategory = Category::query()->where('name', 'ATK & Perlengkapan')->firstOrFail();
    expect($atkCategory->keywords)->toBe('atk, kertas, spidol');
    expect(AuditLog::query()->where('action', 'category.created')->where('entity_id', $atkCategory->id)->exists())->toBeTrue();

    // Unggah struk (FakeOcrProvider mengembalikan Toko ATK Harapan + 2 item + diskon 10.000)
    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('nota_atk.png', 200, 200)],
    ])->assertRedirect();

    $scan = OcrScan::query()->latest('id')->firstOrFail();

    $this->actingAs($bendahara)
        ->get("/scans/{$scan->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('scans/Show')
            ->has('scan.result_json.items', 2)
            ->where('scan.result_json.subtotal', 160000)
            ->where('scan.result_json.discount', 10000)
            ->has('categorySuggestions', 1)
            ->where('categorySuggestions.0.category_id', $atkCategory->id)
            ->where('categories.0.keywords', 'atk, kertas, spidol')
        );

    // Konfirmasi transaksi lalu cek detail transaksi memuat ocrBreakdown
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => true,
        'receipt_type' => ReceiptType::Struk->value,
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $atkCategory->id,
        'fund_source_id' => $bos->id,
        'amount' => 150000,
        'description' => 'Pembelian ATK',
        'counterparty' => 'Toko ATK Harapan',
    ])->assertRedirect();

    $trx = Transaction::query()->latest('id')->firstOrFail();

    $this->actingAs($bendahara)
        ->get("/transactions/{$trx->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/Show')
            ->has('ocrBreakdown.items', 2)
            ->where('ocrBreakdown.subtotal', 160000)
            ->where('ocrBreakdown.discount', 10000)
            ->where('ocrBreakdown.tax', 0)
        );
});
