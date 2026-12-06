<?php

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LedgerService;

test('FR-LED-01 & BR-02: saldo awal periode menghitung saldo awal akun ditambah transaksi aktif sebelumnya tanpa void', function () {
    $user = User::factory()->bendahara()->create();
    $bank = Account::factory()->create([
        'type' => AccountType::Bank,
        'opening_balance' => 10000000,
        'opening_date' => '2026-01-01',
    ]);
    $inCat = Category::factory()->income()->create();
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    // Transaksi bulan sebelumnya (November 2026)
    Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $inCat->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::In,
        'trx_date' => '2026-11-05',
        'amount' => 3000000,
        'created_by' => $user->id,
    ]);
    Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-11-12',
        'amount' => 1200000,
        'created_by' => $user->id,
    ]);
    // Void tidak boleh dihitung (BR-02)
    Transaction::factory()->voided()->create([
        'account_id' => $bank->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-11-20',
        'amount' => 999999,
        'created_by' => $user->id,
    ]);

    $service = app(LedgerService::class);
    $openingDec = $service->getOpeningBalanceForPeriod('2026-12', $bank->id);

    expect($openingDec)->toBe(11800000);
});

test('FR-LED-02 & BR-03: saldo berjalan urut tanggal lalu ID dan draf OCR tidak memengaruhi saldo', function () {
    $user = User::factory()->bendahara()->create();
    $cash = Account::factory()->create([
        'type' => AccountType::Cash,
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
    ]);
    $inCat = Category::factory()->income()->create();
    $outCat = Category::factory()->expense()->create();
    $spp = FundSource::factory()->create(['name' => 'SPP']);

    // Draf OCR (belum confirmed) tidak boleh memengaruhi saldo (BR-03)
    OcrScan::query()->create([
        'user_id' => $user->id,
        'status' => 'needs_review',
        'result_json' => ['total' => 500000, 'date' => '2026-12-05', 'vendor' => 'Toko Test'],
    ]);

    $first = Transaction::factory()->create([
        'account_id' => $cash->id,
        'category_id' => $inCat->id,
        'fund_source_id' => $spp->id,
        'type' => TransactionType::In,
        'trx_date' => '2026-12-05',
        'amount' => 500000,
        'created_by' => $user->id,
    ]);
    $second = Transaction::factory()->create([
        'account_id' => $cash->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $spp->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-05',
        'amount' => 200000,
        'created_by' => $user->id,
    ]);
    $voided = Transaction::factory()->voided()->create([
        'account_id' => $cash->id,
        'category_id' => $outCat->id,
        'fund_source_id' => $spp->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-05',
        'amount' => 100000,
        'created_by' => $user->id,
    ]);

    $ledger = app(LedgerService::class)->getLedger('2026-12', $cash->id);

    expect($ledger['rows'])->toHaveCount(3);
    expect($ledger['rows'][0]['id'])->toBe($first->id);
    expect($ledger['rows'][0]['running_balance'])->toBe(1500000);
    expect($ledger['rows'][1]['id'])->toBe($second->id);
    expect($ledger['rows'][1]['running_balance'])->toBe(1300000);
    expect($ledger['rows'][2]['id'])->toBe($voided->id);
    expect($ledger['rows'][2]['running_balance'])->toBeNull();
    expect($ledger['closing_balance'])->toBe(1300000);
});

test('FR-LED-03, FR-LED-04 & FR-LED-05 (Lampiran B): dashboard identik dengan buku kas dan filter masuk/keluar menjaga saldo berjalan', function () {
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 5000000, 'opening_date' => '2026-01-01']);
    $cash = Account::factory()->create(['type' => AccountType::Cash, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $inCat = Category::factory()->income()->create();
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $t1 = Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $inCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::In, 'trx_date' => '2026-12-02', 'amount' => 2000000, 'created_by' => $pembaca->id,
    ]);
    $t2 = Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $outCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::Out, 'trx_date' => '2026-12-03', 'amount' => 500000, 'created_by' => $pembaca->id,
    ]);
    $t3 = Transaction::factory()->create([
        'account_id' => $cash->id, 'category_id' => $inCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::In, 'trx_date' => '2026-12-04', 'amount' => 300000, 'created_by' => $pembaca->id,
    ]);

    $service = app(LedgerService::class);
    $all = $service->getLedger('2026-12', null);
    $onlyIn = $service->getLedger('2026-12', null, TransactionType::In);
    $onlyOut = $service->getLedger('2026-12', null, TransactionType::Out);
    $dash = $service->getDashboardSummary('2026-12', null);

    // Dashboard == Buku Kas
    expect($dash['opening_balance'])->toBe($all['opening_balance'])->toBe(6000000);
    expect($dash['total_in'])->toBe($all['total_in'])->toBe(2300000);
    expect($dash['total_out'])->toBe($all['total_out'])->toBe(500000);
    expect($dash['closing_balance'])->toBe($all['closing_balance'])->toBe(7800000);

    // Kas Masuk hanya tampil t1 dan t3, tetapi saldo berjalan t3 tetap 7.800.000 (memperhitungkan t2!)
    expect(array_column($onlyIn['rows'], 'id'))->toBe([$t1->id, $t3->id]);
    expect($onlyIn['rows'][0]['running_balance'])->toBe(8000000);
    expect($onlyIn['rows'][1]['running_balance'])->toBe(7800000);

    // Kas Keluar hanya tampil t2, tetapi saldo berjalan t2 tetap 7.500.000
    expect(array_column($onlyOut['rows'], 'id'))->toBe([$t2->id]);
    expect($onlyOut['rows'][0]['running_balance'])->toBe(7500000);

    // Pembaca boleh mengakses /dashboard, /buku-kas, /kas-masuk, /kas-keluar
    $this->actingAs($pembaca)->get('/dashboard?period=2026-12')->assertOk();
    $this->actingAs($pembaca)->get('/buku-kas?period=2026-12')->assertOk();
    $this->actingAs($pembaca)->get('/kas-masuk?period=2026-12')->assertOk();
    $this->actingAs($pembaca)->get('/kas-keluar?period=2026-12')->assertOk();

    // Filter satu akun di dashboard == buku kas akun tsb
    $bankDash = $service->getDashboardSummary('2026-12', $bank->id);
    $bankLedger = $service->getLedger('2026-12', $bank->id);
    expect($bankDash['closing_balance'])->toBe($bankLedger['closing_balance'])->toBe(6500000);
});
