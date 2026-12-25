<?php

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\TransactionSource;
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
use App\Services\LedgerService;
use App\Services\ReportService;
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

test('FR-TRX-08: peran pembaca ditolak mengakses halaman dan aksi transfer', function () {
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_date' => '2026-01-01']);
    $cash = Account::factory()->create(['type' => AccountType::Cash, 'opening_date' => '2026-01-01']);
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $this->actingAs($pembaca)->get('/transfers/create')->assertForbidden();
    $this->actingAs($pembaca)->postJson('/transfers/check-warnings', [
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'from_account_id' => $cash->id,
        'amount' => 100000,
    ])->assertForbidden();
    $this->actingAs($pembaca)->post('/transfers', [
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 500000,
    ])->assertForbidden();
});

test('FR-TRX-08, BR-01, BR-04, BR-08 & BR-10: validasi transfer antar akun', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create([
        'name' => 'Rekening Bank',
        'type' => AccountType::Bank,
        'opening_balance' => 5000000,
        'opening_date' => '2026-03-01',
    ]);
    $cash = Account::factory()->create([
        'name' => 'Kas Tunai',
        'type' => AccountType::Cash,
        'opening_balance' => 1000000,
        'opening_date' => '2026-05-01',
    ]);
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    // Akun asal & tujuan sama, nominal 0, tanpa sumber dana
    $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => $today,
        'from_account_id' => $bank->id,
        'to_account_id' => $bank->id,
        'amount' => 0,
    ])->assertSessionHasErrors(['to_account_id', 'amount', 'fund_source_id']);

    // Tanggal sebelum opening_date salah satu akun (cash opening_date = 2026-05-01)
    $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => '2026-04-15',
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 250000,
    ])->assertSessionHasErrors(['trx_date']);

    // Tanggal masa depan ditolak (BR-08)
    $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 250000,
    ])->assertSessionHasErrors(['trx_date']);

    // Periode tertutup ditolak (BR-04)
    AccountingPeriod::query()->create([
        'period' => '2026-06',
        'status' => 'closed',
        'closed_by' => $bendahara->id,
        'closed_at' => now(),
    ]);

    $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => '2026-06-10',
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 250000,
    ])->assertSessionHasErrors(['trx_date']);
});

test('FR-TRX-08: transfer melebihi saldo diblokir otomatis untuk Kas Tunai maupun Rekening Bank', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create([
        'name' => 'Rekening Bank',
        'type' => AccountType::Bank,
        'opening_balance' => 300000,
        'opening_date' => '2026-01-01',
    ]);
    $cash = Account::factory()->create([
        'name' => 'Kas Tunai',
        'type' => AccountType::Cash,
        'opening_balance' => 100000,
        'opening_date' => '2026-01-01',
    ]);
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    // check-warnings selalu mendeteksi dan mengembalikan policy block untuk Kas Tunai
    $this->actingAs($bendahara)->postJson('/transfers/check-warnings', [
        'trx_date' => $today,
        'from_account_id' => $cash->id,
        'amount' => 250000,
    ])->assertOk()
        ->assertJsonPath('cash_negative.is_negative', true)
        ->assertJsonPath('cash_negative.policy', 'block')
        ->assertJsonPath('cash_negative.min_balance', -150000);

    // check-warnings juga mendeteksi dan memblokir untuk Rekening Bank
    $this->actingAs($bendahara)->postJson('/transfers/check-warnings', [
        'trx_date' => $today,
        'from_account_id' => $bank->id,
        'amount' => 500000,
    ])->assertOk()
        ->assertJsonPath('cash_negative.is_negative', true)
        ->assertJsonPath('cash_negative.policy', 'block')
        ->assertJsonPath('cash_negative.min_balance', -200000);

    // Transfer Kas Tunai melebihi saldo ditolak meskipun confirm_negative_cash = true
    $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => $today,
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'fund_source_id' => $bos->id,
        'amount' => 250000,
        'confirm_negative_cash' => true,
    ])->assertSessionHasErrors(['amount']);

    // Transfer Rekening Bank melebihi saldo juga ditolak otomatis
    $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => $today,
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 500000,
        'confirm_negative_cash' => true,
    ])->assertSessionHasErrors(['amount']);

    expect(Transaction::query()->count())->toBe(0);
});

test('FR-TRX-08 & A2: transfer membentuk pasangan transaksi, netral di total gabungan, tetapi mengubah saldo per akun', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create([
        'name' => 'Rekening Sekolah',
        'type' => AccountType::Bank,
        'opening_balance' => 10000000,
        'opening_date' => '2026-01-01',
    ]);
    $cash = Account::factory()->create([
        'name' => 'Kas Tunai',
        'type' => AccountType::Cash,
        'opening_balance' => 500000,
        'opening_date' => '2026-01-01',
    ]);
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $inCat = Category::factory()->income()->create(['name' => 'Dana BOS']);

    // Tambah 1 transaksi normal agar kita bisa memastikan total_in tidak terinflasi transfer
    Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $inCat->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::In,
        'trx_date' => '2026-12-05',
        'amount' => 2000000,
        'description' => 'Pencairan BOS',
        'created_by' => $bendahara->id,
    ]);

    $slip = UploadedFile::fake()->image('slip-tarik.jpg', 400, 300);

    $response = $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => '2026-12-10',
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 1500000,
        'description' => 'Tarik tunai operasional',
        'reference_no' => 'TRF-001',
        'attachments' => [$slip],
    ]);

    $outTrx = Transaction::query()->where('type', TransactionType::Out->value)->firstOrFail();
    $inTrx = Transaction::query()->where('type', TransactionType::In->value)->where('source', TransactionSource::Transfer->value)->firstOrFail();

    $response->assertRedirect(route('transactions.show', ['transaction' => $outTrx->id]));

    expect($outTrx->transfer_group_id)->not->toBeNull();
    expect($outTrx->transfer_group_id)->toBe($inTrx->transfer_group_id);
    expect($outTrx->transfer_pair_id)->toBe($inTrx->id);
    expect($inTrx->transfer_pair_id)->toBe($outTrx->id);
    expect($outTrx->source)->toBe(TransactionSource::Transfer);
    expect($inTrx->source)->toBe(TransactionSource::Transfer);
    expect($outTrx->attachments()->count())->toBe(1);

    expect(AuditLog::query()->where('action', 'transaction.transfer_created')->count())->toBe(2);

    $ledgerService = app(LedgerService::class);

    // Tampilan gabungan: transfer NETRAL (tidak menaikkan total_in/total_out)
    $combined = $ledgerService->getLedger('2026-12', null);
    expect($combined['opening_balance'])->toBe(10500000);
    expect($combined['total_in'])->toBe(2000000);
    expect($combined['total_out'])->toBe(0);
    expect($combined['closing_balance'])->toBe(12500000);

    // Saldo berjalan baris transfer pada gabungan tetap 12.500.000
    foreach ($combined['rows'] as $row) {
        expect($row['running_balance'])->toBe(12500000);
    }

    // Per akun: transfer DIHITUNG di saldo masing-masing akun
    $bankLedger = $ledgerService->getLedger('2026-12', $bank->id);
    expect($bankLedger['total_in'])->toBe(2000000);
    expect($bankLedger['total_out'])->toBe(1500000);
    expect($bankLedger['closing_balance'])->toBe(10500000);

    $cashLedger = $ledgerService->getLedger('2026-12', $cash->id);
    expect($cashLedger['total_in'])->toBe(1500000);
    expect($cashLedger['total_out'])->toBe(0);
    expect($cashLedger['closing_balance'])->toBe(2000000);

    // Dashboard & Laporan Bulanan gabungan tetap konsisten (A2)
    $dashboard = $ledgerService->getDashboardSummary('2026-12', null);
    expect($dashboard['total_in'])->toBe(2000000);
    expect($dashboard['total_out'])->toBe(0);
    expect($dashboard['closing_balance'])->toBe(12500000);

    $report = app(ReportService::class)->buildMonthlyReport('2026-12', null);
    expect($report['summary']['total_in'])->toBe(2000000);
    expect($report['summary']['total_out'])->toBe(0);
    expect(collect($report['fund_source_recap'])->firstWhere('fund_source_name', 'BOS')['total_out'])->toBe(0);
    expect(collect($report['category_recap'])->whereIn('category_name', ['Transfer Keluar', 'Transfer Masuk'])->count())->toBe(0);
});

test('FR-TRX-08: transfer tidak dapat diedit satu sisi dan void membatalkan kedua sisi sekaligus', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create([
        'name' => 'Rekening Bank',
        'type' => AccountType::Bank,
        'opening_balance' => 5000000,
        'opening_date' => '2026-01-01',
    ]);
    $cash = Account::factory()->create([
        'name' => 'Kas Tunai',
        'type' => AccountType::Cash,
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
    ]);
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $this->actingAs($bendahara)->post('/transfers', [
        'trx_date' => '2026-12-12',
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 400000,
        'description' => 'Isi ulang kas kecil',
    ])->assertRedirect();

    $outTrx = Transaction::query()->where('type', TransactionType::Out->value)->firstOrFail();
    $inTrx = Transaction::query()->where('type', TransactionType::In->value)->firstOrFail();

    // GET edit di-redirect kembali ke halaman detail dengan pesan error
    $this->actingAs($bendahara)
        ->get("/transactions/{$outTrx->id}/edit")
        ->assertRedirect(route('transactions.show', ['transaction' => $outTrx->id]))
        ->assertSessionHas('error');

    // PUT edit langsung ditolak
    $this->actingAs($bendahara)->put("/transactions/{$outTrx->id}", [
        'type' => 'out',
        'trx_date' => '2026-12-12',
        'account_id' => $bank->id,
        'category_id' => $outTrx->category_id,
        'fund_source_id' => $bos->id,
        'amount' => 500000,
        'description' => 'Coba ubah satu sisi',
    ])->assertSessionHasErrors(['transaction']);

    // Void salah satu sisi (misal sisi IN) membatalkan KEDUA sisi
    $this->actingAs($bendahara)->post("/transactions/{$inTrx->id}/void", [
        'void_reason' => 'Salah nominal tarik tunai',
    ])->assertRedirect(route('transactions.show', ['transaction' => $inTrx->id]));

    $outTrx->refresh();
    $inTrx->refresh();

    expect($outTrx->status)->toBe(TransactionStatus::Void);
    expect($inTrx->status)->toBe(TransactionStatus::Void);
    expect($outTrx->void_reason)->toBe('Salah nominal tarik tunai');
    expect($inTrx->void_reason)->toBe('Salah nominal tarik tunai');
    expect(AuditLog::query()->where('action', 'transaction.voided')->count())->toBe(2);

    $ledgerService = app(LedgerService::class);
    expect($ledgerService->getLedger('2026-12', $bank->id)['closing_balance'])->toBe(5000000);
    expect($ledgerService->getLedger('2026-12', $cash->id)['closing_balance'])->toBe(1000000);
});
