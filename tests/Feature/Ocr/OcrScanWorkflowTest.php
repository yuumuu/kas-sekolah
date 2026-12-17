<?php

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\OcrScanStatus;
use App\Enums\ReceiptType;
use App\Enums\TransactionSource;
use App\Enums\TransactionType;
use App\Jobs\ProcessOcrScanJob;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrCorrection;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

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

test('Lampiran A & BR-09: pembaca ditolak di semua rute /scans dan foto draf OCR, namun boleh lihat bukti setelah dikonfirmasi', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $this->actingAs($pembaca)->get('/scans/create')->assertForbidden();
    $this->actingAs($pembaca)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('kuitansi.png', 200, 200)],
    ])->assertForbidden();

    // Bendahara membuat scan
    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('struk.png', 200, 200)],
    ])->assertRedirect();

    $scan = OcrScan::query()->with('attachments')->firstOrFail();
    $attachment = $scan->attachments->firstOrFail();

    // Pembaca ditolak mengakses scan & lampiran draf OCR yang belum dikonfirmasi
    $this->actingAs($pembaca)->get("/scans/{$scan->id}")->assertForbidden();
    $this->actingAs($pembaca)->post("/scans/{$scan->id}/confirm", [])->assertForbidden();
    $this->actingAs($pembaca)->delete("/scans/{$scan->id}")->assertForbidden();
    $this->actingAs($pembaca)->get("/attachments/{$attachment->id}")->assertForbidden();

    // Setelah dikonfirmasi bendahara, pembaca boleh melihat lampiran transaksi resmi
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => true,
        'receipt_type' => ReceiptType::Struk->value,
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 150000,
        'description' => 'ATK Sekolah',
        'counterparty' => 'Toko ATK Harapan',
    ])->assertRedirect();

    $this->actingAs($pembaca)->get("/attachments/{$attachment->id}")->assertOk();
});

test('FR-OCR-01 & FR-OCR-03: validasi 1-5 foto, mode queue vs sync', function () {
    $bendahara = User::factory()->bendahara()->create();

    // Tolak > 5 foto
    $sixPhotos = array_map(
        fn (int $i) => UploadedFile::fake()->image("foto_{$i}.png", 120, 120),
        range(1, 6),
    );
    $this->actingAs($bendahara)->post('/scans', ['photos' => $sixPhotos])
        ->assertSessionHasErrors(['photos']);

    // Tolak berkas PDF pada alur scan foto OCR
    $pdf = UploadedFile::fake()->create('dokumen.pdf', 50, 'application/pdf');
    $this->actingAs($bendahara)->post('/scans', ['photos' => [$pdf]])
        ->assertSessionHasErrors(['photos']);

    // Mode queue: dispatch ProcessOcrScanJob & status queued
    Queue::fake();
    config()->set('ocr.execution_mode', 'queue');

    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [
            UploadedFile::fake()->image('lembar1.png', 160, 160),
            UploadedFile::fake()->image('lembar2.png', 160, 160),
        ],
    ])->assertRedirect();

    $queuedScan = OcrScan::query()->with('attachments')->latest('id')->firstOrFail();
    expect($queuedScan->status)->toBe(OcrScanStatus::Queued);
    expect($queuedScan->attachments)->toHaveCount(2);
    Queue::assertPushed(ProcessOcrScanJob::class, fn (ProcessOcrScanJob $job) => $job->ocrScanId === $queuedScan->id);

    // Endpoint JSON polling
    $this->actingAs($bendahara)
        ->getJson("/scans/{$queuedScan->id}")
        ->assertOk()
        ->assertJsonPath('scan.status', 'queued');
});

test('FR-OCR-03: mode sync langsung memproses scan hingga status needs_review', function () {
    $bendahara = User::factory()->bendahara()->create();
    config()->set('ocr.execution_mode', 'sync');

    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('struk_sync.png', 160, 160)],
    ])->assertRedirect();

    $syncScan = OcrScan::query()->latest('id')->firstOrFail();
    expect($syncScan->status)->toBe(OcrScanStatus::NeedsReview);
    expect($syncScan->engine)->toBe('fake');
    expect($syncScan->receipt_type)->toBe(ReceiptType::Struk);
    expect($syncScan->result_json['total'])->toBe(150000);
});

test('FR-OCR-15: sakelar ocr_enabled=false memakai mode manual tanpa antrean atau panggilan API luar', function () {
    Http::preventStrayRequests();
    Queue::fake();

    AppSetting::query()->first()->update(['ocr_enabled' => false]);
    config()->set('ocr.driver', 'gemini');
    config()->set('ocr.execution_mode', 'queue');

    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('kuitansi_manual.png', 160, 160)],
    ])->assertRedirect();

    Http::assertNothingSent();
    Queue::assertNothingPushed();

    $scan = OcrScan::query()->firstOrFail();
    expect($scan->status)->toBe(OcrScanStatus::NeedsReview);
    expect($scan->engine)->toBe('manual');

    // Tetap bisa dikonfirmasi secara manual dan tidak mengotori ocr_corrections
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => true,
        'receipt_type' => ReceiptType::NotaCetak->value,
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 125000,
        'description' => 'Pembelian tinta manual',
        'counterparty' => 'Toko Print',
    ])->assertRedirect();

    expect(OcrCorrection::query()->count())->toBe(0);
    expect(Transaction::query()->where('source', TransactionSource::Ocr->value)->count())->toBe(1);
});

test('FR-OCR-08, FR-OCR-09, FR-OCR-11, BR-03, BR-04 & BR-06: konfirmasi atomik, koreksi OCR, tutup periode, dan kas negatif', function () {
    $bendahara = User::factory()->bendahara()->create();
    $cash = Account::factory()->create(['type' => AccountType::Cash, 'opening_balance' => 200000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');
    $currentPeriod = substr($today, 0, 7);

    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [
            UploadedFile::fake()->image('struk_part1.png', 160, 160),
            UploadedFile::fake()->image('struk_part2.png', 160, 160),
        ],
    ])->assertRedirect();

    $scan = OcrScan::query()->with('attachments')->firstOrFail();

    // BR-03: Draf scan belum memengaruhi saldo
    expect(app(LedgerService::class)->getOpeningBalanceForPeriod($currentPeriod, $cash->id))->toBe(200000);
    expect(Transaction::query()->count())->toBe(0);

    // FR-OCR-08: Tolak jika verified_checkbox tidak dicentang
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => false,
        'trx_date' => $today,
        'account_id' => $cash->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 150000,
        'description' => 'ATK',
        'counterparty' => 'Toko ATK Harapan',
    ])->assertSessionHasErrors(['verified_checkbox']);

    // BR-06: Kas Tunai negatif wajib konfirmasi saat melebihi saldo 200.000
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => true,
        'trx_date' => $today,
        'account_id' => $cash->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 250000,
        'description' => 'ATK besar',
        'counterparty' => 'Toko ATK Harapan',
        'confirm_negative_cash' => false,
    ])->assertSessionHasErrors(['confirm_negative_cash']);

    // BR-04: Periode tertutup menolak konfirmasi
    AccountingPeriod::query()->create(['period' => $currentPeriod, 'status' => 'closed']);
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => true,
        'trx_date' => $today,
        'account_id' => $cash->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 150000,
        'description' => 'ATK',
        'counterparty' => 'Toko ATK Harapan',
    ])->assertSessionHasErrors(['trx_date']);

    AccountingPeriod::query()->where('period', $currentPeriod)->update(['status' => 'open']);

    // Konfirmasi valid dengan koreksi nominal (150000 -> 175000) & jenis kuitansi (struk -> tulis_tangan)
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => true,
        'receipt_type' => ReceiptType::TulisTangan->value,
        'trx_date' => $today,
        'account_id' => $cash->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 175000,
        'description' => 'Pembelian kertas dan spidol',
        'counterparty' => 'Toko ATK Baru',
        'reference_no' => 'BKK-OCR-01',
    ])->assertRedirect();

    $scan->refresh();
    $trx = Transaction::query()->with('attachments')->findOrFail($scan->confirmed_transaction_id);

    expect($scan->status)->toBe(OcrScanStatus::Confirmed);
    expect($scan->receipt_type)->toBe(ReceiptType::TulisTangan);
    expect($scan->is_handwritten)->toBeTrue();
    expect($trx->type)->toBe(TransactionType::Out);
    expect($trx->source)->toBe(TransactionSource::Ocr);
    expect($trx->amount)->toBe(175000);
    expect($trx->attachments)->toHaveCount(2);

    // Saldo LedgerService berkurang menjadi 25.000
    $ledger = app(LedgerService::class)->getLedger($currentPeriod, $cash->id);
    expect($ledger['closing_balance'])->toBe(25000);

    // 3 baris ocr_corrections tercatat (date, total, vendor)
    $corrections = OcrCorrection::query()->where('ocr_scan_id', $scan->id)->get()->keyBy('field');
    expect($corrections)->toHaveCount(3);
    expect($corrections->get('total')->ocr_value)->toBe('150000');
    expect($corrections->get('total')->final_value)->toBe('175000');
    expect($corrections->get('vendor')->final_value)->toBe('Toko ATK Baru');

    // Audit log tertulis
    expect(AuditLog::query()->where('action', 'transaction.created')->where('entity_id', $trx->id)->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'ocr_scan.confirmed')->where('entity_id', $scan->id)->exists())->toBeTrue();

    // Konfirmasi ganda dan buang draf terkonfirmasi ditolak
    $this->actingAs($bendahara)->post("/scans/{$scan->id}/confirm", [
        'verified_checkbox' => true,
        'trx_date' => $today,
        'account_id' => $cash->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 175000,
        'description' => 'Ganda',
    ])->assertSessionHasErrors(['scan']);

    $this->actingAs($bendahara)->delete("/scans/{$scan->id}")
        ->assertSessionHasErrors(['scan']);
});

test('FR-OCR-10 & FR-TRX-07: gagal OCR membuka fallback manual dan peringatan duplikat hash/kombinasi bekerja', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    // Buat scan normal lalu gagal dengan nama "fail"
    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('fail_receipt.png', 160, 160)],
    ])->assertRedirect();

    $failedScan = OcrScan::query()->with('attachments')->firstOrFail();
    $this->actingAs($bendahara)->post("/scans/{$failedScan->id}/check-warnings", [
        'trx_date' => $today,
        'account_id' => $bank->id,
        'amount' => 90000,
        'counterparty' => 'Warung Uji',
    ])->assertOk();

    // Simpan fallback manual pada scan berstatus failed
    $this->actingAs($bendahara)->post("/scans/{$failedScan->id}/confirm", [
        'verified_checkbox' => true,
        'receipt_type' => ReceiptType::Struk->value,
        'trx_date' => $today,
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 90000,
        'description' => 'Fallback manual setelah gagal OCR',
        'counterparty' => 'Warung Uji',
    ])->assertRedirect();

    $failedScan->refresh();
    expect($failedScan->status)->toBe(OcrScanStatus::Confirmed);

    // Peringatan duplikat kombinasi tanggal/nominal/toko terdeteksi pada scan baru
    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('kuitansi_baru.png', 160, 160)],
    ])->assertRedirect();

    $newScan = OcrScan::query()->with('attachments')->latest('id')->firstOrFail();
    $warningResp = $this->actingAs($bendahara)->postJson("/scans/{$newScan->id}/check-warnings", [
        'trx_date' => $today,
        'account_id' => $bank->id,
        'amount' => 90000,
        'counterparty' => 'warung uji',
    ])->assertOk();

    expect($warningResp->json('duplicates'))->not->toBeEmpty();

    // Buang draf menghapus berkas fisik dari private_proofs
    $paths = $newScan->attachments->pluck('path')->all();
    foreach ($paths as $path) {
        Storage::disk('private_proofs')->assertExists($path);
    }

    $this->actingAs($bendahara)->delete("/scans/{$newScan->id}")->assertRedirect('/scans/create');

    $newScan->refresh();
    expect($newScan->status)->toBe(OcrScanStatus::Discarded);
    expect(Attachment::query()->where('ocr_scan_id', $newScan->id)->count())->toBe(0);
    foreach ($paths as $path) {
        Storage::disk('private_proofs')->assertMissing($path);
    }
});
