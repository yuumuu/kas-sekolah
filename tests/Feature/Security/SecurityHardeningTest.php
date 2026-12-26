<?php

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Exports\SpreadsheetSanitizer;
use App\Models\Account;
use App\Models\AppNotification;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\ReportTemplate;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('SpreadsheetSanitizer menetralisir karakter awal rumus Excel', function () {
    expect(SpreadsheetSanitizer::cell('=SUM(A1:A2)'))->toBe("'=SUM(A1:A2)");
    expect(SpreadsheetSanitizer::cell('+12345'))->toBe("'+12345");
    expect(SpreadsheetSanitizer::cell('-12345'))->toBe("'-12345");
    expect(SpreadsheetSanitizer::cell('@cmd'))->toBe("'@cmd");
    expect(SpreadsheetSanitizer::cell("\tfoo"))->toBe("'\tfoo");
    expect(SpreadsheetSanitizer::cell("\rfoo"))->toBe("'\rfoo");
    expect(SpreadsheetSanitizer::cell('Pembelian ATK biasa'))->toBe('Pembelian ATK biasa');
    expect(SpreadsheetSanitizer::cell(null))->toBe('');
});

test('NotificationController menolak open redirect berbasis backslash atau protocol-relative', function () {
    $user = User::factory()->bendahara()->create();
    $notification = AppNotification::query()->create([
        'user_id' => $user->id,
        'type' => 'info',
        'severity' => 'info',
        'title' => 'Test',
        'message' => 'Pesan uji',
        'created_at' => now(),
    ]);

    foreach (['//evil.example/phish', '/\\evil.example/phish', 'http://evil.example'] as $badUrl) {
        $response = $this->actingAs($user)
            ->from('/notifikasi')
            ->post("/notifikasi/{$notification->id}/read", [
                'redirect_to' => $badUrl,
            ]);

        $response->assertRedirect('/notifikasi');
    }
});

test('AttachmentController menyertakan header Cache-Control private no-store dan CSP', function () {
    Storage::fake('private_proofs');
    $user = User::factory()->bendahara()->create();
    $account = Account::factory()->create(['type' => AccountType::Cash]);
    $category = Category::factory()->expense()->create();
    $fundSource = FundSource::factory()->create();

    $trx = Transaction::factory()->create([
        'account_id' => $account->id,
        'category_id' => $category->id,
        'fund_source_id' => $fundSource->id,
        'type' => TransactionType::Out,
        'created_by' => $user->id,
    ]);

    Storage::disk('private_proofs')->put('2026/12/proof.png', 'fake-png-bytes');
    $attachment = Attachment::query()->create([
        'transaction_id' => $trx->id,
        'disk' => 'private_proofs',
        'path' => '2026/12/proof.png',
        'original_name' => 'proof.png',
        'mime' => 'image/png',
        'size' => 14,
        'sha256' => hash('sha256', 'fake-png-bytes'),
        'uploaded_by' => $user->id,
    ]);

    $response = $this->actingAs($user)->get("/attachments/{$attachment->id}");
    $response->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
    expect($response->headers->get('Content-Security-Policy'))->toContain("default-src 'none'");
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

test('SystemSettingController menolak gemini_model dengan path traversal atau query injection', function () {
    $admin = User::factory()->admin()->create();

    foreach (['../secret', 'gemini-2.5-flash?key=abc', 'model/sub'] as $badModel) {
        $this->actingAs($admin)
            ->put('/pengaturan/sistem', [
                'system_name' => 'Buku Kas Sekolah',
                'default_theme' => 'light',
                'default_icon_pack' => 'sticker',
                'ocr_enabled' => false,
                'ocr_driver' => 'manual',
                'ocr_execution_mode' => 'queue',
                'ocr_confidence_threshold' => 0.75,
                'gemini_model' => $badModel,
                'gemini_timeout' => 25,
                'max_upload_size_mb' => 10,
                'max_scan_photos' => 5,
                'ocr_draft_retention_days' => 14,
            ])
            ->assertSessionHasErrors('gemini_model');
    }
});

test('ReportController menghasilkan PDF valid dengan nomor halaman tanpa isPhpEnabled', function () {
    $user = User::factory()->bendahara()->create();
    ReportTemplate::query()->create([
        'name' => 'Template Uji PDF Aman',
        'is_default' => true,
        'config' => [
            'title' => 'LAPORAN KAS',
            'subtitle' => 'Uji Aman',
            'show_logo' => false,
            'show_opening_balance' => true,
            'show_transactions' => true,
            'show_void_transactions' => false,
            'show_category_recap' => true,
            'show_account_recap' => true,
            'show_fund_source_recap' => true,
            'show_attachment_list' => true,
            'show_footer' => true,
            'show_page_numbers' => true,
            'page_number_position' => 'right',
            'show_print_timestamp' => true,
            'left_signer_label' => 'Kepala Sekolah',
            'left_signer_name' => 'A',
            'right_signer_label' => 'Bendahara',
            'right_signer_name' => 'B',
            'footer_note' => 'Catatan Uji',
        ],
    ]);

    $response = $this->actingAs($user)
        ->get('/laporan/bulanan/export?format=pdf&period=2026-12&orientation=landscape');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/pdf');
    expect($response->getContent())->toStartWith('%PDF-');
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});
