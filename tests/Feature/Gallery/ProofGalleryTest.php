<?php

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('galeri bukti dapat diakses semua peran aktif dan menampilkan jumlah tumpukan multi-bukti', function () {
    $admin = User::factory()->admin()->create();
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();

    $cash = Account::factory()->create(['type' => AccountType::Cash, 'opening_date' => '2026-01-01']);
    $cat = Category::factory()->expense()->create();
    $fund = FundSource::factory()->create();

    $trxWithTwo = Transaction::factory()->create([
        'account_id' => $cash->id,
        'category_id' => $cat->id,
        'fund_source_id' => $fund->id,
        'type' => TransactionType::Out,
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'amount' => 250000,
        'description' => 'Pembelian kertas multi nota',
        'reference_no' => 'BKK-GLR-001',
        'created_by' => $bendahara->id,
    ]);

    foreach (['nota-1.png', 'nota-2.png'] as $idx => $name) {
        Attachment::query()->create([
            'transaction_id' => $trxWithTwo->id,
            'sort_order' => $idx,
            'disk' => 'private_proofs',
            'path' => "gallery/{$name}",
            'original_name' => $name,
            'mime' => 'image/png',
            'size' => 1024,
            'sha256' => hash('sha256', $name),
            'uploaded_by' => $bendahara->id,
        ]);
    }

    // Transaksi tanpa lampiran tidak muncul di galeri
    Transaction::factory()->create([
        'account_id' => $cash->id,
        'category_id' => $cat->id,
        'fund_source_id' => $fund->id,
        'type' => TransactionType::Out,
        'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'amount' => 50000,
        'description' => 'Tanpa bukti',
        'created_by' => $bendahara->id,
    ]);

    foreach ([$admin, $bendahara, $pembaca] as $actor) {
        $this->actingAs($actor)
            ->get('/galeri-bukti')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('gallery/Index')
                ->where('stats.transactions_count', 1)
                ->where('stats.files_count', 2)
                ->where('stats.image_files_count', 2)
                ->where('stats.pdf_files_count', 0)
                ->where('stats.total_posted_transactions', 2)
                ->where('stats.coverage_pct', fn ($val) => (float) $val === 50.0)
                ->where('items.data.0.attachments_count', 2)
                ->where('items.data.0.reference_no', 'BKK-GLR-001')
            );
    }
});
