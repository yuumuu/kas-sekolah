<?php

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Attachment;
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

test('FR-TRX-05 & NFR-04: menolak file palsu menyamar JPG dan menyimpan file valid privat dengan nama acak', function () {
    $bendahara = User::factory()->bendahara()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 5000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    $fakeScript = UploadedFile::fake()->createWithContent('nota.jpg', '<?php echo "hacked"; ?>');

    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 120000, 'description' => 'Upload file palsu',
        'attachments' => [$fakeScript],
    ])->assertSessionHasErrors('attachments');

    // Upload JPEG asli
    $jpeg = UploadedFile::fake()->image('kuitansi-asli.jpg', 200, 120);
    $this->actingAs($bendahara)->post('/transactions', [
        'type' => 'out', 'trx_date' => $today, 'account_id' => $bank->id, 'category_id' => $outCat->id,
        'fund_source_id' => $bos->id, 'amount' => 120000, 'description' => 'Upload JPEG asli',
        'attachments' => [$jpeg],
    ])->assertRedirect();

    $attachment = Attachment::query()->firstOrFail();
    expect($attachment->disk)->toBe('private_proofs');
    expect($attachment->path)->not->toContain('kuitansi-asli');
    Storage::disk('private_proofs')->assertExists($attachment->path);
});

test('BR-09: unduh lampiran hanya untuk pengguna aktif terautentikasi dengan header nosniff', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $inactive = User::factory()->inactive()->create();
    $trx = Transaction::factory()->create(['created_by' => $bendahara->id]);

    $path = '2026/12/test-bukti.png';
    Storage::disk('private_proofs')->put($path, 'png-dummy-content');
    $attachment = Attachment::query()->create([
        'transaction_id' => $trx->id,
        'sort_order' => 0,
        'disk' => 'private_proofs',
        'path' => $path,
        'original_name' => 'test-bukti.png',
        'mime' => 'image/png',
        'size' => strlen('png-dummy-content'),
        'sha256' => hash('sha256', 'png-dummy-content'),
        'uploaded_by' => $bendahara->id,
    ]);

    // Guest diarahkan ke login
    $this->get("/attachments/{$attachment->id}")->assertRedirect(route('login'));

    // Akun nonaktif ditolak (FR-AUTH-08)
    $this->actingAs($inactive)->get("/attachments/{$attachment->id}")->assertRedirect(route('login'));

    // Bendahara dan pembaca boleh mengakses dengan X-Content-Type-Options: nosniff
    $this->actingAs($bendahara)
        ->get("/attachments/{$attachment->id}")
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($pembaca)
        ->get("/attachments/{$attachment->id}")
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('BR-13: bendahara ditolak menghapus bukti terakhir dari pengeluaran >= ambang, pembaca ditolak 403', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $bank = Account::factory()->create(['type' => AccountType::Bank, 'opening_balance' => 5000000, 'opening_date' => '2026-01-01']);
    $outCat = Category::factory()->expense()->create();
    $bos = FundSource::factory()->create(['name' => 'BOS']);

    $trx = Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $outCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::Out, 'trx_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'amount' => 150000, 'created_by' => $bendahara->id,
    ]);

    Storage::disk('private_proofs')->put('2026/12/a.png', 'a');
    Storage::disk('private_proofs')->put('2026/12/b.png', 'b');

    $att1 = Attachment::query()->create([
        'transaction_id' => $trx->id, 'sort_order' => 0, 'disk' => 'private_proofs', 'path' => '2026/12/a.png',
        'original_name' => 'a.png', 'mime' => 'image/png', 'size' => 1, 'sha256' => hash('sha256', 'a'), 'uploaded_by' => $bendahara->id,
    ]);
    $att2 = Attachment::query()->create([
        'transaction_id' => $trx->id, 'sort_order' => 1, 'disk' => 'private_proofs', 'path' => '2026/12/b.png',
        'original_name' => 'b.png', 'mime' => 'image/png', 'size' => 1, 'sha256' => hash('sha256', 'b'), 'uploaded_by' => $bendahara->id,
    ]);

    // Pembaca selalu 403
    $this->actingAs($pembaca)->delete("/attachments/{$att1->id}")->assertForbidden();

    // Hapus salah satu saat masih ada 2 lampiran berhasil
    $this->actingAs($bendahara)->delete("/attachments/{$att1->id}")->assertRedirect();
    expect(Attachment::find($att1->id))->toBeNull();

    // Hapus lampiran terakhir dari pengeluaran >= ambang ditolak (BR-13)
    $this->actingAs($bendahara)->delete("/attachments/{$att2->id}")->assertSessionHasErrors('attachments');
    expect(Attachment::find($att2->id))->not->toBeNull();
});
