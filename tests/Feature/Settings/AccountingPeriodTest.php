<?php

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\User;

beforeEach(function () {
    AppSetting::query()->firstOrCreate(
        ['id' => 1],
        [
            'receipt_required_threshold' => 0,
            'max_upload_size_mb' => 10,
            'max_scan_photos' => 5,
            'cash_negative_policy' => CashNegativePolicy::Warn,
            'allow_future_transaction_date' => false,
            'ocr_enabled' => false,
            'ocr_draft_retention_days' => 14,
        ],
    );
});

test('FR-AUD-01, FR-AUD-02 & BR-04: tutup dan buka kembali periode menegakkan kunci transaksi dan wajib alasan', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    // Pembaca ditolak mengelola periode
    $this->actingAs($pembaca)->get('/pengaturan/periode')->assertForbidden();
    $this->actingAs($pembaca)->post('/pengaturan/periode/close', ['period' => '2026-10'])->assertForbidden();

    // Bendahara menutup periode 2026-10
    $this->actingAs($bendahara)->get('/pengaturan/periode?year=2026')->assertOk();
    $this->actingAs($bendahara)->post('/pengaturan/periode/close', ['period' => '2026-10'])->assertRedirect();

    $record = AccountingPeriod::query()->where('period', '2026-10')->firstOrFail();
    expect($record->status)->toBe('closed');
    expect($record->closed_by)->toBe($bendahara->id);
    expect(AuditLog::query()->where('action', 'accounting_period.closed')->exists())->toBeTrue();

    // Transaksi baru di 2026-10 ditolak (BR-04)
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => '2026-10-15', 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 50000, 'description' => 'Ditolak karena tutup',
    ])->assertSessionHasErrors('trx_date');

    // Buka kembali tanpa alasan ditolak (FR-AUD-02)
    $this->actingAs($bendahara)->post('/pengaturan/periode/reopen', [
        'period' => '2026-10',
        'reopen_reason' => '',
    ])->assertSessionHasErrors('reopen_reason');

    // Buka kembali dengan alasan berhasil & tercatat di audit log
    $this->actingAs($bendahara)->post('/pengaturan/periode/reopen', [
        'period' => '2026-10',
        'reopen_reason' => 'Koreksi kuitansi tertinggal',
    ])->assertRedirect();

    $record->refresh();
    expect($record->status)->toBe('open');
    expect($record->reopen_reason)->toBe('Koreksi kuitansi tertinggal');
    expect($record->reopened_by)->toBe($bendahara->id);
    expect(AuditLog::query()->where('action', 'accounting_period.reopened')->exists())->toBeTrue();

    // Setelah dibuka kembali, transaksi di 2026-10 kembali diizinkan
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => '2026-10-15', 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 50000, 'description' => 'Kuitansi susulan',
    ])->assertRedirect();
});
