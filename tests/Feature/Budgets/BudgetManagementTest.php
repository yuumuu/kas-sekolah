<?php

use App\Enums\AccountType;
use App\Enums\BudgetPeriodType;
use App\Enums\CashNegativePolicy;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AppNotification;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\TransferService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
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

test('F2-M3: pembaca boleh melihat anggaran namun ditolak saat membuat atau menghapus', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $outCat = Category::factory()->expense()->create(['name' => 'ATK & Perlengkapan']);

    $budget = Budget::query()->create([
        'category_id' => $outCat->id,
        'period_type' => BudgetPeriodType::Monthly,
        'period_key' => '2026-12',
        'amount' => 1000000,
        'created_by' => $bendahara->id,
    ]);

    $this->actingAs($pembaca)->get('/anggaran?period_type=monthly&period_key=2026-12')->assertOk();
    $this->actingAs($pembaca)->post('/anggaran', [
        'category_id' => $outCat->id,
        'period_type' => 'monthly',
        'period_key' => '2026-12',
        'amount' => 500000,
    ])->assertForbidden();
    $this->actingAs($pembaca)->delete("/anggaran/{$budget->id}")->assertForbidden();
});

test('F2-M3 (A3): CRUD anggaran bulanan dan tahunan serta realisasi tanpa void dan tanpa transfer', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 10000000, 'opening_date' => '2026-01-01']);
    $cash = Account::factory()->create(['type' => AccountType::Cash, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $atk = Category::factory()->expense()->create(['name' => 'ATK & Perlengkapan']);
    $konsumsi = Category::factory()->expense()->create(['name' => 'Konsumsi Rapat']);

    // Validasi nominal <= 0 dan format period_key salah
    $this->actingAs($bendahara)->post('/anggaran', [
        'category_id' => $atk->id,
        'period_type' => 'monthly',
        'period_key' => '2026',
        'amount' => 0,
    ])->assertSessionHasErrors(['period_key', 'amount']);

    // Buat anggaran bulanan
    $this->actingAs($bendahara)->post('/anggaran', [
        'category_id' => $atk->id,
        'period_type' => 'monthly',
        'period_key' => '2026-12',
        'amount' => 1000000,
        'notes' => 'RKAS Desember',
    ])->assertRedirect();

    // Upsert (update) anggaran bulanan yang sama
    $this->actingAs($bendahara)->post('/anggaran', [
        'category_id' => $atk->id,
        'period_type' => 'monthly',
        'period_key' => '2026-12',
        'amount' => 1200000,
        'notes' => 'Revisi RKAS',
    ])->assertRedirect();

    expect(Budget::query()->count())->toBe(1);
    $budget = Budget::query()->firstOrFail();
    expect($budget->amount)->toBe(1200000);
    expect(AuditLog::query()->where('action', 'budget.created')->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'budget.updated')->count())->toBe(1);

    // Buat anggaran tahunan
    $this->actingAs($bendahara)->post('/anggaran', [
        'category_id' => $atk->id,
        'period_type' => 'yearly',
        'period_key' => '2026',
        'amount' => 5000000,
    ])->assertRedirect();

    // Transaksi aktif ATK (Desember & Mei)
    Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $atk->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-05',
        'amount' => 600000,
        'created_by' => $bendahara->id,
    ]);
    Transaction::factory()->create([
        'account_id' => $bank->id,
        'category_id' => $atk->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-05-10',
        'amount' => 400000,
        'created_by' => $bendahara->id,
    ]);
    // Transaksi VOID tidak boleh dihitung (BR-02)
    Transaction::factory()->voided()->create([
        'account_id' => $bank->id,
        'category_id' => $atk->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-08',
        'amount' => 900000,
        'created_by' => $bendahara->id,
    ]);
    // Transaksi TRANSFER tidak boleh dihitung (A2)
    app(TransferService::class)->create([
        'trx_date' => '2026-12-10',
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'fund_source_id' => $bos->id,
        'amount' => 500000,
    ], [], $bendahara);
    // Transaksi kategori tanpa anggaran → masuk daftar unbudgeted
    Transaction::factory()->create([
        'account_id' => $cash->id,
        'category_id' => $konsumsi->id,
        'fund_source_id' => $bos->id,
        'type' => TransactionType::Out,
        'trx_date' => '2026-12-12',
        'amount' => 150000,
        'created_by' => $bendahara->id,
    ]);

    $service = app(BudgetService::class);
    $monthly = $service->getSummary(BudgetPeriodType::Monthly, '2026-12');
    expect($monthly['total_budget'])->toBe(1200000);
    expect($monthly['total_realized'])->toBe(600000);
    expect($monthly['total_remaining'])->toBe(600000);
    expect($monthly['overall_pct'])->toBe(50.0);
    expect($monthly['unbudgeted'])->toHaveCount(1);
    expect($monthly['unbudgeted'][0]['category_id'])->toBe($konsumsi->id);

    $yearly = $service->getSummary(BudgetPeriodType::Yearly, '2026');
    expect($yearly['total_budget'])->toBe(5000000);
    expect($yearly['total_realized'])->toBe(1000000);
    expect($yearly['overall_pct'])->toBe(20.0);

    // Pastikan Inertia page ter-render dengan benar
    $this->actingAs($bendahara)
        ->get('/anggaran?period_type=monthly&period_key=2026-12')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('budgets/Index')
            ->where('summary.total_realized', 600000)
            ->has('summary.rows', 1)
            ->has('summary.unbudgeted', 1)
        );

    // Hapus anggaran
    $this->actingAs($bendahara)->delete("/anggaran/{$budget->id}")->assertRedirect();
    expect(Budget::query()->find($budget->id))->toBeNull();
    expect(AuditLog::query()->where('action', 'budget.deleted')->count())->toBe(1);
});

test('F2-M3 (A4): transaksi mencapai 80% dan 100% anggaran memicu notifikasi in-app tanpa duplikat', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 5000000, 'opening_date' => '2026-01-01']);
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $atk = Category::factory()->expense()->create(['name' => 'ATK & Perlengkapan']);

    Budget::query()->create([
        'category_id' => $atk->id,
        'period_type' => BudgetPeriodType::Monthly,
        'period_key' => '2026-12',
        'amount' => 100000,
        'created_by' => $bendahara->id,
    ]);

    // Pengeluaran 80.000 (80%) → memicu budget_warning untuk bendahara & pembaca
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out',
        'trx_date' => '2026-12-05',
        'account_id' => $bank->id,
        'category_id' => $atk->id,
        'fund_source_id' => $bos->id,
        'amount' => 80000,
        'description' => 'Pembelian ATK 1',
    ])->assertRedirect();

    expect(AppNotification::query()->where('type', 'budget_warning')->count())->toBe(2);

    // Pengeluaran tambahan 10.000 (total 90%) → tidak boleh duplikat budget_warning
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out',
        'trx_date' => '2026-12-06',
        'account_id' => $bank->id,
        'category_id' => $atk->id,
        'fund_source_id' => $bos->id,
        'amount' => 10000,
        'description' => 'Pembelian ATK 2',
    ])->assertRedirect();

    expect(AppNotification::query()->where('type', 'budget_warning')->count())->toBe(2);

    // Pengeluaran tambahan 20.000 (total 110%) → memicu budget_exceeded untuk keduanya
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out',
        'trx_date' => '2026-12-07',
        'account_id' => $bank->id,
        'category_id' => $atk->id,
        'fund_source_id' => $bos->id,
        'amount' => 20000,
        'description' => 'Pembelian ATK 3',
    ])->assertRedirect();

    expect(AppNotification::query()->where('type', 'budget_exceeded')->count())->toBe(2);
    expect(AppNotification::query()->where('user_id', $pembaca->id)->whereNull('read_at')->count())->toBe(2);
});

test('ringkasan anggaran menyertakan sparkline, status counts, dan fitur salin pagu bulan sebelumnya', function () {
    $bendahara = User::factory()->bendahara()->create();
    $atk = Category::factory()->expense()->create(['name' => 'ATK & Perlengkapan']);
    $listrik = Category::factory()->expense()->create(['name' => 'Listrik & Internet']);

    Budget::query()->create([
        'category_id' => $atk->id,
        'period_type' => BudgetPeriodType::Monthly,
        'period_key' => '2026-11',
        'amount' => 1000000,
        'created_by' => $bendahara->id,
    ]);
    Budget::query()->create([
        'category_id' => $listrik->id,
        'period_type' => BudgetPeriodType::Monthly,
        'period_key' => '2026-11',
        'amount' => 1500000,
        'created_by' => $bendahara->id,
    ]);
    // Sudah ada di Desember → tidak boleh tertimpa saat salin
    Budget::query()->create([
        'category_id' => $atk->id,
        'period_type' => BudgetPeriodType::Monthly,
        'period_key' => '2026-12',
        'amount' => 1200000,
        'created_by' => $bendahara->id,
    ]);

    $this->actingAs($bendahara)
        ->get('/anggaran?period_type=monthly&period_key=2026-12')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.prev_budget_count', 2)
            ->where('summary.ok_count', 1)
            ->has('summary.realized_sparkline', 6)
        );

    $this->actingAs($bendahara)
        ->post('/anggaran/salin-sebelumnya', [
            'period_type' => 'monthly',
            'period_key' => '2026-12',
        ])
        ->assertRedirect();

    $decAtk = Budget::query()
        ->where('category_id', $atk->id)
        ->where('period_key', '2026-12')
        ->firstOrFail();
    $decListrik = Budget::query()
        ->where('category_id', $listrik->id)
        ->where('period_key', '2026-12')
        ->firstOrFail();

    expect($decAtk->amount)->toBe(1200000);
    expect($decListrik->amount)->toBe(1500000);
    expect(AuditLog::query()->where('action', 'budget.copied_from_previous')->count())->toBe(1);
});
