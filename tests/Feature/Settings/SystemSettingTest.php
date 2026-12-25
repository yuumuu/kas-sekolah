<?php

use App\Enums\UserRole;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    AppSetting::query()->firstOrCreate(['id' => 1]);
});

test('pengaturan sistem hanya dapat diakses oleh peran Admin Sistem', function () {
    $pembaca = User::factory()->pembaca()->create();
    $bendahara = User::factory()->bendahara()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($pembaca)->get('/pengaturan/sistem')->assertForbidden();
    $this->actingAs($bendahara)->get('/pengaturan/sistem')->assertForbidden();

    $this->actingAs($bendahara)->put('/pengaturan/sistem', [
        'system_name' => 'Diubah Bendahara',
        'default_theme' => 'dark',
        'default_icon_pack' => 'solar',
        'ocr_enabled' => true,
        'ocr_driver' => 'gemini',
        'ocr_execution_mode' => 'queue',
        'ocr_confidence_threshold' => 0.75,
        'gemini_model' => 'gemini-2.5-flash',
        'gemini_timeout' => 25,
        'max_upload_size_mb' => 10,
        'max_scan_photos' => 5,
        'ocr_draft_retention_days' => 14,
    ])->assertForbidden();

    $this->actingAs($admin)->get('/pengaturan/sistem')->assertOk();
});

test('admin dapat menyimpan pengaturan sistem dan api key terenkripsi tanpa bocor ke audit log', function () {
    $admin = User::factory()->admin()->create();
    $secretKey = 'AIzaSyTEST_SECRET_KEY_1234567890';

    $this->actingAs($admin)->put('/pengaturan/sistem', [
        'system_name' => 'Kas SD Harapan',
        'sidebar_brand_mode' => 'both',
        'system_short_code' => 'sdh',
        'default_theme' => 'dark',
        'default_icon_pack' => 'solar',
        'default_table_density' => 'comfortable',
        'table_striped' => false,
        'auto_reference_no' => true,
        'ocr_enabled' => true,
        'ocr_driver' => 'gemini',
        'ocr_execution_mode' => 'sync',
        'ocr_confidence_threshold' => 0.8,
        'gemini_api_key' => $secretKey,
        'gemini_model' => 'gemini-2.5-flash',
        'gemini_timeout' => 20,
        'max_upload_size_mb' => 8,
        'max_scan_photos' => 4,
        'ocr_draft_retention_days' => 21,
        'maintenance_notice' => 'Jadwal tutup buku tanggal 5.',
    ])->assertRedirect();

    $setting = AppSetting::query()->findOrFail(1);
    expect($setting->system_name)->toBe('Kas SD Harapan');
    expect($setting->sidebar_brand_mode)->toBe('both');
    expect($setting->system_short_code)->toBe('SDH');
    expect($setting->default_theme)->toBe('dark');
    expect($setting->default_icon_pack)->toBe('solar');
    expect($setting->default_table_density)->toBe('comfortable');
    expect($setting->table_striped)->toBeFalse();
    expect($setting->auto_reference_no)->toBeTrue();
    expect($setting->effectiveGeminiApiKey())->toBe($secretKey);
    expect($setting->maskedGeminiApiKey())->not->toContain($secretKey);

    // Pastikan kolom mentah di database terenkripsi, bukan plaintext
    $rawColumn = (string) DB::table('app_settings')->where('id', 1)->value('gemini_api_key');
    expect($rawColumn)->not->toBe($secretKey);
    expect($rawColumn)->not->toContain('TEST_SECRET_KEY');

    // Pastikan nilai asli api key tidak tercatat di audit log
    $audit = AuditLog::query()->where('action', 'system_setting.updated')->latest('id')->firstOrFail();
    expect(json_encode($audit->new_values))->not->toContain($secretKey);
    expect(json_encode($audit->old_values))->not->toContain($secretKey);
    expect($audit->new_values['gemini_api_key_status'] ?? null)->toBe('Diperbarui');

    // Hapus api key
    $this->actingAs($admin)->put('/pengaturan/sistem', [
        'system_name' => 'Kas SD Harapan',
        'default_theme' => 'light',
        'default_icon_pack' => 'sticker',
        'ocr_enabled' => false,
        'ocr_driver' => 'manual',
        'ocr_execution_mode' => 'queue',
        'ocr_confidence_threshold' => 0.75,
        'gemini_api_key' => '',
        'clear_gemini_api_key' => true,
        'gemini_model' => 'gemini-2.5-flash',
        'gemini_timeout' => 25,
        'max_upload_size_mb' => 10,
        'max_scan_photos' => 5,
        'ocr_draft_retention_days' => 14,
        'maintenance_notice' => '',
    ])->assertRedirect();

    $setting->refresh();
    expect($setting->hasStoredGeminiApiKey())->toBeFalse();
});

test('bendahara tidak boleh membuat atau mengubah akun Admin Sistem', function () {
    $bendahara = User::factory()->bendahara()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($bendahara)->post('/pengaturan/pengguna', [
        'name' => 'Admin Palsu',
        'email' => 'fakeadmin@sekolah.sch.id',
        'password' => 'password123',
        'role' => UserRole::Admin->value,
    ])->assertForbidden();

    $this->actingAs($bendahara)->put("/pengaturan/pengguna/{$admin->id}", [
        'name' => 'Diubah Bendahara',
        'email' => $admin->email,
        'role' => UserRole::Pembaca->value,
        'is_active' => false,
    ])->assertForbidden();

    expect($admin->fresh()->is_active)->toBeTrue();
    expect($admin->fresh()->role)->toBe(UserRole::Admin);
});

test('admin sistem aktif terakhir tidak dapat diturunkan perannya', function () {
    $admin1 = User::factory()->admin()->create();
    $admin2 = User::factory()->admin()->create();

    // Admin 2 menurunkan admin1 diperbolehkan selama admin2 aktif
    $this->actingAs($admin2)->put("/pengaturan/pengguna/{$admin1->id}", [
        'name' => $admin1->name,
        'email' => $admin1->email,
        'role' => UserRole::Bendahara->value,
        'is_active' => true,
    ])->assertRedirect();

    // Admin 2 kini satu-satunya admin aktif, tidak boleh turun peran
    $this->actingAs($admin2)->put("/pengaturan/pengguna/{$admin2->id}", [
        'name' => $admin2->name,
        'email' => $admin2->email,
        'role' => UserRole::Bendahara->value,
        'is_active' => true,
    ])->assertSessionHasErrors('role');

    expect($admin2->fresh()->role)->toBe(UserRole::Admin);
});

test('toggle-active data master berjalan untuk akun, kategori, dan sumber dana', function () {
    $bendahara = User::factory()->bendahara()->create();
    $account = Account::factory()->create(['is_active' => true]);
    $category = Category::factory()->expense()->create(['is_active' => true]);
    $fundSource = FundSource::factory()->create(['is_active' => true]);

    $this->actingAs($bendahara)->patch("/pengaturan/akun/{$account->id}/toggle-active")->assertRedirect();
    $this->actingAs($bendahara)->patch("/pengaturan/kategori/{$category->id}/toggle-active")->assertRedirect();
    $this->actingAs($bendahara)->patch("/pengaturan/sumber-dana/{$fundSource->id}/toggle-active")->assertRedirect();

    expect($account->fresh()->is_active)->toBeFalse();
    expect($category->fresh()->is_active)->toBeFalse();
    expect($fundSource->fresh()->is_active)->toBeFalse();
});
