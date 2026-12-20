<?php

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\TransferService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    AppSetting::query()->firstOrCreate(
        ['id' => 1],
        [
            'receipt_required_threshold' => 100000,
            'max_upload_size_mb' => 10,
            'max_scan_photos' => 5,
            'cash_negative_policy' => 'warn',
            'allow_future_transaction_date' => false,
            'ocr_enabled' => false,
            'ocr_draft_retention_days' => 14,
        ],
    );
});

test('FR-LED-07: filter lanjutan menyaring baris sambil mempertahankan saldo berjalan dan total periode', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create([
        'name' => 'Rekening Sekolah',
        'type' => AccountType::Bank,
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
    ]);
    $cash = Account::factory()->create([
        'name' => 'Kas Tunai',
        'type' => AccountType::Cash,
        'opening_balance' => 200000,
        'opening_date' => '2026-01-01',
    ]);

    $catBos = Category::factory()->income()->create(['name' => 'Dana BOS']);
    $catAtk = Category::factory()->expense()->create(['name' => 'ATK & Perlengkapan']);
    $catKonsumsi = Category::factory()->expense()->create(['name' => 'Konsumsi Rapat']);

    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $spp = FundSource::factory()->create(['name' => 'SPP']);

    $t1 = Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $catBos->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::In,
        'trx_date' => '2026-12-02',
        'amount' => 3000000,
        'description' => 'Pencairan Tahap 2',
        'counterparty' => 'Dinas Pendidikan',
        'reference_no' => 'BKM-01',
        'created_by' => $bendahara->id,
    ]);

    $t2 = Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $catAtk->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-05',
        'amount' => 250000,
        'description' => 'Beli kertas HVS',
        'counterparty' => 'Toko Harapan Jaya',
        'reference_no' => 'BKK-02',
        'created_by' => $bendahara->id,
    ]);

    $t3 = Transaction::factory()->create([
        'account_id' => $cash->id,
        'category_id' => $catKonsumsi->id,
        'fund_source_id' => $spp->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-07',
        'amount' => 75000,
        'description' => 'Snack rapat guru',
        'counterparty' => 'Warung Bu Ani',
        'reference_no' => 'BKK-03',
        'created_by' => $bendahara->id,
    ]);

    $t4Void = Transaction::factory()->voided()->create([
        'account_id' => $cash->id,
        'category_id' => $catAtk->id,
        'fund_source_id' => $spp->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-08',
        'amount' => 90000,
        'description' => 'Batal beli spidol',
        'created_by' => $bendahara->id,
    ]);

    app(TransferService::class)->create([
        'trx_date' => '2026-12-10',
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 500000,
        'description' => 'Tarik tunai mingguan',
        'reference_no' => 'TRF-09',
    ], [], $bendahara);

    $service = app(LedgerService::class);

    // Total periode tanpa filter (gabungan: opening 1.2jt + 3jt - 250rb - 75rb = 3.875.000)
    $unfiltered = $service->getLedger('2026-12', null);
    expect($unfiltered['closing_balance'])->toBe(3875000);
    expect($unfiltered['total_in'])->toBe(3000000);
    expect($unfiltered['total_out'])->toBe(325000);

    // Filter kata kunci q (case-insensitive) cocok counterparty
    $byQuery = $service->getLedger('2026-12', null, null, ['q' => 'harapan jaya']);
    expect($byQuery['has_active_filters'])->toBeTrue();
    expect($byQuery['rows'])->toHaveCount(1);
    expect($byQuery['rows'][0]['id'])->toBe($t2->id);
    expect($byQuery['rows'][0]['running_balance'])->toBe(3950000); // 1.2jt + 3jt - 250rb
    expect($byQuery['closing_balance'])->toBe(3875000);

    // Filter kategori & nomor ID (#id)
    $byId = $service->getLedger('2026-12', null, null, ['q' => "#{$t3->id}"]);
    expect($byId['rows'])->toHaveCount(1);
    expect($byId['rows'][0]['id'])->toBe($t3->id);
    expect($byId['rows'][0]['running_balance'])->toBe(3875000);

    // Filter status = void
    $byVoid = $service->getLedger('2026-12', null, null, ['status' => 'void']);
    expect($byVoid['rows'])->toHaveCount(1);
    expect($byVoid['rows'][0]['id'])->toBe($t4Void->id);
    expect($byVoid['filtered_void_count'])->toBe(1);

    // Filter rentang nominal (min_amount & max_amount)
    $byAmount = $service->getLedger('2026-12', null, null, [
        'min_amount' => 100000,
        'max_amount' => 300000,
    ]);
    expect($byAmount['rows'])->toHaveCount(1);
    expect($byAmount['rows'][0]['id'])->toBe($t2->id);

    // Filter sumber dana SPP
    $bySource = $service->getLedger('2026-12', null, null, ['fund_source_id' => $spp->id]);
    expect($bySource['rows'])->toHaveCount(2);

    // Filter transfer = only & exclude
    $onlyTransfer = $service->getLedger('2026-12', null, null, ['transfer' => 'only']);
    expect($onlyTransfer['rows'])->toHaveCount(2);
    expect($onlyTransfer['filtered_posted_total'])->toBe(1000000);

    $excludeTransfer = $service->getLedger('2026-12', null, null, ['transfer' => 'exclude']);
    expect($excludeTransfer['rows'])->toHaveCount(4);

    // Pastikan controller mengirimkan props categories, fundSources, filters, dan has_active_filters
    $this->actingAs($bendahara)
        ->get("/buku-kas?period=2026-12&q=BKM-01&category_id={$catBos->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ledger/Index')
            ->where('ledger.has_active_filters', true)
            ->has('ledger.rows', 1)
            ->where('ledger.rows.0.id', $t1->id)
            ->where('filters.q', 'BKM-01')
            ->where('filters.category_id', $catBos->id)
            ->has('categories')
            ->has('fundSources')
        );
});
