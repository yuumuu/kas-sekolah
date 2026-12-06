<?php

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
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
            'ocr_enabled' => false,
            'ocr_draft_retention_days' => 14,
        ],
    );
});

test('FR-TRX-01, FR-TRX-02, BR-01 & BR-10: validasi tambah transaksi dan pembatasan peran pembaca', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $inCat = Category::factory()->income()->create();
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    // Pembaca ditolak (403) saat mencoba menambah transaksi
    $this->actingAs($pembaca)->post('/transactions', [
        'type' => 'in',
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $inCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 50000,
        'description' => 'Tes pembaca',
    ])->assertForbidden();

    // Nominal <= 0 (BR-01) dan tanpa fund_source_id (BR-10) ditolak
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'in',
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $inCat->id,
        'amount' => 0,
        'description' => 'Tidak valid',
    ])->assertSessionHasErrors(['amount', 'fund_source_id']);

    // Kategori salah tipe ditolak
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'in',
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 50000,
        'description' => 'Kategori salah',
    ])->assertSessionHasErrors(['category_id']);

    // Kas masuk valid berhasil & mencatat audit log
    $response = $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'in',
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $inCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 750000,
        'description' => 'Penerimaan Dana BOS',
        'counterparty' => 'Dinas Pendidikan',
        'reference_no' => 'BKM-001',
    ]);

    $created = Transaction::query()->firstOrFail();
    $response->assertRedirect(route('transactions.show', ['transaction' => $created->id]));
    expect($created->amount)->toBe(750000);
    expect($created->counterparty)->toBe('Dinas Pendidikan');
    expect(AuditLog::query()->where('entity_id', $created->id)->where('action', 'transaction.created')->exists())->toBeTrue();
});

test('FR-TRX-03 & FR-AUD-03: ubah transaksi mencatat old_values dan new_values di audit_logs serta menolak ubah transaksi void', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $trx = Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'amount' => 50000,
        'description' => 'Keterangan lama',
        'created_by' => $bendahara->id,
    ]);

    $this->actingAs($bendahara)->put("/transactions/{$trx->id}", [
        'type' => 'out',
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 75000,
        'description' => 'Keterangan baru',
    ])->assertRedirect(route('transactions.show', ['transaction' => $trx->id]));

    $log = AuditLog::query()->where('entity_id', $trx->id)->where('action', 'transaction.updated')->firstOrFail();
    expect($log->old_values['amount'])->toBe(50000);
    expect($log->new_values['amount'])->toBe(75000);
    expect($log->old_values['description'])->toBe('Keterangan lama');
    expect($log->new_values['description'])->toBe('Keterangan baru');

    // Setelah di-void, tidak bisa diubah lagi
    $this->actingAs($bendahara)->post("/transactions/{$trx->id}/void", [
        'void_reason' => 'Salah input',
    ])->assertRedirect();

    $this->actingAs($bendahara)->put("/transactions/{$trx->id}", [
        'type' => 'out',
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 80000,
        'description' => 'Coba ubah void',
    ])->assertSessionHasErrors('transaction');
});

test('FR-TRX-03 & BR-04: periode tertutup menolak tambah, ubah (periode lama maupun baru), dan void', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    AccountingPeriod::query()->create([
        'period' => '2026-10',
        'status' => 'closed',
        'closed_by' => $bendahara->id,
        'closed_at' => now(),
    ]);

    // Tambah di periode tertutup ditolak
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out',
        'trx_date' => '2026-10-15',
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'amount' => 25000,
        'description' => 'Ditolak periode tutup',
    ])->assertSessionHasErrors('trx_date');

    $closedTrx = Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $outCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::Out, 'trx_date' => '2026-10-10', 'amount' => 25000, 'created_by' => $bendahara->id,
    ]);

    // Ubah dari periode tertutup ke terbuka ditolak
    $this->actingAs($bendahara)->put("/transactions/{$closedTrx->id}", [
        'type' => 'out', 'trx_date' => '2026-11-10', 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 25000, 'description' => 'Pindah keluar',
    ])->assertSessionHasErrors('trx_date');

    // Void di periode tertutup ditolak
    $this->actingAs($bendahara)->post("/transactions/{$closedTrx->id}/void", [
        'void_reason' => 'Coba void periode tutup',
    ])->assertSessionHasErrors('void_reason');

    $openTrx = Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $outCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::Out, 'trx_date' => '2026-11-10', 'amount' => 25000, 'created_by' => $bendahara->id,
    ]);

    // Memindahkan dari periode terbuka ke periode tertutup ditolak
    $this->actingAs($bendahara)->put("/transactions/{$openTrx->id}", [
        'type' => 'out', 'trx_date' => '2026-10-10', 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 25000, 'description' => 'Pindah masuk tutup',
    ])->assertSessionHasErrors('trx_date');
});

test('FR-TRX-04 & BR-05: void wajib alasan, data tidak dihapus, dan rute DELETE dinonaktifkan', function () {
    $bendahara = User::factory()->bendahara()->create();
    $trx = Transaction::factory()->create(['created_by' => $bendahara->id]);

    $this->actingAs($bendahara)->delete("/transactions/{$trx->id}")->assertStatus(405);

    $this->actingAs($bendahara)->post("/transactions/{$trx->id}/void", [
        'void_reason' => '',
    ])->assertSessionHasErrors('void_reason');

    $this->actingAs($bendahara)->post("/transactions/{$trx->id}/void", [
        'void_reason' => 'Kuitansi salah catat',
    ])->assertRedirect();

    $trx->refresh();
    expect($trx->status)->toBe(TransactionStatus::Void);
    expect($trx->void_reason)->toBe('Kuitansi salah catat');
    expect($trx->voided_by)->toBe($bendahara->id);
});

test('FR-TRX-06 & BR-13: bukti wajib untuk pengeluaran >= ambang, pemasukan tidak wajib, ambang 0 menonaktifkan', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 5000000, 'opening_date' => '2026-01-01']);
    $inCat = Category::factory()->income()->create();
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    // Pengeluaran 100.000 tanpa bukti ditolak
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 100000, 'description' => 'Wajib bukti',
    ])->assertSessionHasErrors('attachments');

    // Pengeluaran 100.000 dengan bukti berhasil
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 100000, 'description' => 'Dengan bukti',
        'attachments' => [UploadedFile::fake()->image('nota.png', 100, 100)],
    ])->assertRedirect();

    // Pemasukan >= 100.000 tidak wajib bukti
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'in', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $inCat->id,
        'fund_source_id' => $bos->id, 'amount' => 500000, 'description' => 'Pemasukan tanpa bukti',
    ])->assertRedirect();

    // Ambang 0 menonaktifkan kewajiban
    AppSetting::query()->first()->update(['receipt_required_threshold' => 0]);
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 250000, 'description' => 'Ambang nonaktif',
    ])->assertRedirect();
});

test('FR-TRX-07: deteksi duplikat hash file maupun kombinasi tanggal+nominal+penerima tidak memblokir penyimpanan', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 5000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    $proof = UploadedFile::fake()->image('struk-sama.png', 120, 120);
    $proofBytes = file_get_contents($proof->getRealPath());

    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 150000, 'description' => 'Pembelian ATK',
        'counterparty' => 'Toko Harapan',
        'attachments' => [$proof],
    ])->assertRedirect();

    $duplicateUpload = UploadedFile::fake()->createWithContent('salinan-lain.png', $proofBytes);

    $check = $this->actingAs($bendahara)->postJson('/transactions/check-warnings', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id,
        'amount' => 150000, 'counterparty' => 'toko harapan',
        'attachments' => [$duplicateUpload],
    ])->assertOk()->json();

    expect($check['duplicates'])->not->toBeEmpty();

    // Tetap boleh disimpan (non-blocking)
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 150000, 'description' => 'Pembelian ATK kedua',
        'counterparty' => 'Toko Harapan',
        'attachments' => [UploadedFile::fake()->createWithContent('salinan-kedua.png', $proofBytes)],
    ])->assertRedirect();

    expect(Transaction::query()->count())->toBe(2);
});

test('FR-TRX-09 & BR-06: kebijakan kas tunai negatif warn+konfirmasi vs block, akun bank tidak diblokir', function () {
    $bendahara = User::factory()->bendahara()->create();
    $cash = Account::factory()->create(['type' => AccountType::Cash, 'opening_balance' => 50000, 'opening_date' => '2026-01-01']);
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 50000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    // Mode warn: tanpa konfirmasi ditolak
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $cash->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 80000, 'description' => 'Melebihi kas tunai',
    ])->assertSessionHasErrors('confirm_negative_cash');

    // Mode warn: dengan konfirmasi berhasil
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $cash->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 80000, 'description' => 'Melebihi kas tunai terkonfirmasi',
        'confirm_negative_cash' => true,
    ])->assertRedirect();

    // Mode block: selalu ditolak bahkan dengan konfirmasi
    AppSetting::query()->first()->update(['cash_negative_policy' => CashNegativePolicy::Block]);
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $cash->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 20000, 'description' => 'Diblokir kebijakan',
        'confirm_negative_cash' => true,
    ])->assertSessionHasErrors('amount');

    // Akun bank tidak diblokir kebijakan Kas Tunai negatif
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 80000, 'description' => 'Bank negatif diperbolehkan',
    ])->assertRedirect();
});

test('BR-08 & FR-LED-06: validasi batas tanggal transaksi dan akses halaman detail oleh bendahara dan pembaca', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-06-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $tomorrow = now('Asia/Jakarta')->addDay()->format('Y-m-d');

    // Sebelum opening_date akun ditolak
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => '2026-05-31', 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 25000, 'description' => 'Sebelum saldo awal',
    ])->assertSessionHasErrors('trx_date');

    // Tanggal masa depan ditolak bila setting false
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $tomorrow, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 25000, 'description' => 'Masa depan ditolak',
    ])->assertSessionHasErrors('trx_date');

    // Tanggal masa depan diizinkan bila setting true
    AppSetting::query()->first()->update(['allow_future_transaction_date' => true]);
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $tomorrow, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 25000, 'description' => 'Masa depan diizinkan',
    ])->assertRedirect();

    $trx = Transaction::query()->firstOrFail();

    // Detail transaksi dapat dilihat bendahara dan pembaca (FR-LED-06)
    $this->actingAs($bendahara)->get("/transactions/{$trx->id}")->assertOk();
    $this->actingAs($pembaca)->get("/transactions/{$trx->id}")->assertOk();
});
