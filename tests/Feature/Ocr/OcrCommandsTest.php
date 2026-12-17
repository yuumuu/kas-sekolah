<?php

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\OcrScanStatus;
use App\Enums\ReceiptType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrCorrection;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Models\User;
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
});

test('FR-OCR-14: ocr:prune-drafts membersihkan draf kedaluwarsa beserta berkas fisik tanpa menyentuh scan terkonfirmasi', function () {
    $user = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $oldDraftPath = 'ocr/old/draft.png';
    $freshDraftPath = 'ocr/fresh/draft.png';
    $confirmedPath = 'ocr/confirmed/proof.png';

    Storage::disk('private_proofs')->put($oldDraftPath, 'old');
    Storage::disk('private_proofs')->put($freshDraftPath, 'fresh');
    Storage::disk('private_proofs')->put($confirmedPath, 'confirmed');

    // Draf lama (20 hari lalu)
    $oldScan = OcrScan::query()->create(['user_id' => $user->id, 'status' => OcrScanStatus::NeedsReview]);
    $oldScan->forceFill(['created_at' => now()->subDays(20), 'updated_at' => now()->subDays(20)])->saveQuietly();
    Attachment::query()->create([
        'ocr_scan_id' => $oldScan->id, 'disk' => 'private_proofs', 'path' => $oldDraftPath,
        'original_name' => 'old.png', 'mime' => 'image/png', 'size' => 3, 'sha256' => hash('sha256', 'old'), 'uploaded_by' => $user->id,
    ]);

    // Draf baru (3 hari lalu)
    $freshScan = OcrScan::query()->create(['user_id' => $user->id, 'status' => OcrScanStatus::NeedsReview]);
    Attachment::query()->create([
        'ocr_scan_id' => $freshScan->id, 'disk' => 'private_proofs', 'path' => $freshDraftPath,
        'original_name' => 'fresh.png', 'mime' => 'image/png', 'size' => 5, 'sha256' => hash('sha256', 'fresh'), 'uploaded_by' => $user->id,
    ]);

    // Scan terkonfirmasi lama (30 hari lalu) — TIDAK BOLEH disentuh
    $trx = Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $outCat->id, 'fund_source_id' => $bos->id, 'created_by' => $user->id,
    ]);
    $confirmedScan = OcrScan::query()->create([
        'user_id' => $user->id, 'status' => OcrScanStatus::Confirmed, 'confirmed_transaction_id' => $trx->id,
    ]);
    $confirmedScan->forceFill(['created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)])->saveQuietly();
    Attachment::query()->create([
        'transaction_id' => $trx->id, 'ocr_scan_id' => $confirmedScan->id, 'disk' => 'private_proofs', 'path' => $confirmedPath,
        'original_name' => 'confirmed.png', 'mime' => 'image/png', 'size' => 9, 'sha256' => hash('sha256', 'confirmed'), 'uploaded_by' => $user->id,
    ]);

    // Dry run tidak menghapus apa pun
    $this->artisan('ocr:prune-drafts', ['--dry-run' => true])->assertSuccessful();
    Storage::disk('private_proofs')->assertExists($oldDraftPath);
    expect(OcrScan::query()->whereKey($oldScan->id)->exists())->toBeTrue();

    // Eksekusi nyata
    $this->artisan('ocr:prune-drafts')->assertSuccessful();
    Storage::disk('private_proofs')->assertMissing($oldDraftPath);
    Storage::disk('private_proofs')->assertExists($freshDraftPath);
    Storage::disk('private_proofs')->assertExists($confirmedPath);
    expect(OcrScan::query()->whereKey($oldScan->id)->exists())->toBeFalse();
    expect(OcrScan::query()->whereKey($freshScan->id)->exists())->toBeTrue();
    expect(OcrScan::query()->whereKey($confirmedScan->id)->exists())->toBeTrue();
});

test('FR-OCR-17: ocr:evaluate menghitung exact match per receipt_type, p95 waktu proses, dan mengekspor CSV', function () {
    $user = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $makeScan = function (string $engine, ?ReceiptType $type, int $ms, array $fields) use ($user, $bank, $outCat, $bos): OcrScan {
        $trx = Transaction::factory()->create([
            'account_id' => $bank->id, 'category_id' => $outCat->id, 'fund_source_id' => $bos->id, 'created_by' => $user->id,
        ]);
        $scan = OcrScan::query()->create([
            'user_id' => $user->id,
            'status' => OcrScanStatus::Confirmed,
            'engine' => $engine,
            'receipt_type' => $type,
            'is_handwritten' => $type?->isHandwritten() ?? false,
            'processing_ms' => $ms,
            'confirmed_transaction_id' => $trx->id,
        ]);

        foreach ($fields as $field => [$ocrVal, $finalVal]) {
            OcrCorrection::query()->create([
                'ocr_scan_id' => $scan->id,
                'field' => $field,
                'ocr_value' => $ocrVal,
                'final_value' => $finalVal,
            ]);
        }

        return $scan;
    };

    // 2 struk: 1 exact total & date, 1 meleset total tapi exact date
    $makeScan('gemini', ReceiptType::Struk, 1200, [
        'total' => ['100000', '100000'],
        'date' => ['2026-12-10', '2026-12-10'],
        'vendor' => ['Toko A', 'Toko A'],
    ]);
    $makeScan('gemini', ReceiptType::Struk, 2400, [
        'total' => ['150000', '155000'],
        'date' => ['2026-12-11', '2026-12-11'],
        'vendor' => ['Toko B', 'toko b jaya'],
    ]);

    // 1 tulis tangan (terpisah dari ringkasan cetak)
    $makeScan('gemini', ReceiptType::TulisTangan, 1800, [
        'total' => ['50000', '60000'],
        'date' => ['2026-12-12', '2026-12-13'],
        'vendor' => ['Warung', 'Warung Bu Ani'],
    ]);

    // 1 mode manual (harus diabaikan oleh ocr:evaluate)
    $makeScan('manual', ReceiptType::Struk, 10, [
        'total' => [null, '75000'],
        'date' => [null, '2026-12-14'],
        'vendor' => [null, 'Toko Manual'],
    ]);

    $csvPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ocr_eval_'.uniqid().'.csv';

    try {
        $this->artisan('ocr:evaluate', ['--csv' => $csvPath])
            ->expectsOutputToContain('ringkasan_cetak')
            ->expectsOutputToContain('tulis_tangan')
            ->assertSuccessful();

        expect(is_file($csvPath))->toBeTrue();

        $rows = [];
        $handle = fopen($csvPath, 'rb');
        $headers = fgetcsv($handle);
        while (($line = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($headers, $line);
        }
        fclose($handle);

        $byType = collect($rows)->keyBy('receipt_type');

        expect((int) $byType->get('struk')['scans_count'])->toBe(2);
        expect((float) $byType->get('struk')['total_exact_pct'])->toBe(50.0);
        expect((float) $byType->get('struk')['date_exact_pct'])->toBe(100.0);
        expect((int) $byType->get('struk')['p95_processing_ms'])->toBe(2400);

        expect((int) $byType->get('tulis_tangan')['scans_count'])->toBe(1);
        expect((float) $byType->get('tulis_tangan')['total_exact_pct'])->toBe(0.0);

        // ringkasan_cetak hanya berisi 2 struk (manual & tulis_tangan tidak ikut)
        expect((int) $byType->get('ringkasan_cetak')['scans_count'])->toBe(2);
        expect((int) $byType->get('semua_jenis')['scans_count'])->toBe(3);
    } finally {
        @unlink($csvPath);
    }
});
