<?php

use App\Enums\CashNegativePolicy;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\SchoolProfile;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

test('FR-MST-01 & BR-12: saldo awal dan tanggal saldo awal akun dikunci setelah ada transaksi termasuk void', function () {
    $bendahara = User::factory()->bendahara()->create();
    $account = Account::factory()->create([
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
    ]);

    // Sebelum ada transaksi, saldo awal masih dapat diubah
    $this->actingAs($bendahara)->put("/pengaturan/akun/{$account->id}", [
        'name' => $account->name,
        'type' => $account->type->value,
        'opening_balance' => 2000000,
        'opening_date' => '2026-01-02',
        'is_active' => true,
    ])->assertRedirect();

    expect($account->fresh()->opening_balance)->toBe(2000000);

    // Tambah 1 transaksi berstatus VOID — tetap harus mengunci saldo awal (BR-12)
    Transaction::factory()->voided()->create([
        'account_id' => $account->id,
        'created_by' => $bendahara->id,
    ]);

    $this->actingAs($bendahara)->put("/pengaturan/akun/{$account->id}", [
        'name' => $account->name,
        'type' => $account->type->value,
        'opening_balance' => 5000000,
        'opening_date' => '2026-01-03',
        'is_active' => true,
    ])->assertSessionHasErrors(['opening_balance', 'opening_date']);

    expect($account->fresh()->opening_balance)->toBe(2000000);
    expect($account->fresh()->opening_date->format('Y-m-d'))->toBe('2026-01-02');

    // Mengubah nama akun tetap diperbolehkan meskipun saldo awal terkunci
    $this->actingAs($bendahara)->put("/pengaturan/akun/{$account->id}", [
        'name' => 'Rekening Giro Sekolah',
        'type' => $account->type->value,
        'opening_balance' => 2000000,
        'opening_date' => '2026-01-02',
        'is_active' => true,
    ])->assertRedirect();

    expect($account->fresh()->name)->toBe('Rekening Giro Sekolah');
});

test('FR-MST-02, FR-MST-05 & BR-07: kategori dan sumber dana terpakai tidak dapat dihapus', function () {
    $bendahara = User::factory()->bendahara()->create();
    $category = Category::factory()->expense()->create();
    $fundSource = FundSource::factory()->create();

    Transaction::factory()->create([
        'category_id' => $category->id,
        'fund_source_id' => $fundSource->id,
        'created_by' => $bendahara->id,
    ]);

    $this->actingAs($bendahara)
        ->delete("/pengaturan/kategori/{$category->id}")
        ->assertSessionHasErrors('category');

    $this->actingAs($bendahara)
        ->delete("/pengaturan/sumber-dana/{$fundSource->id}")
        ->assertSessionHasErrors('fund_source');

    expect(Category::find($category->id))->not->toBeNull();
    expect(FundSource::find($fundSource->id))->not->toBeNull();
});

test('FR-MST-03 & NFR-04: profil sekolah dan logo PNG disanitasi tanpa error', function () {
    Storage::fake('public');
    $bendahara = User::factory()->bendahara()->create();
    $profile = SchoolProfile::query()->create(['id' => 1, 'name' => 'Sekolah Awal']);

    $logo = UploadedFile::fake()->image('logo.png', 120, 120);

    $this->actingAs($bendahara)->post('/pengaturan/profil', [
        'name' => 'SD Muhammadiyah Harapan',
        'address' => 'Jl. Pendidikan No. 45',
        'treasurer_name' => 'Siti Rahmawati',
        'principal_name' => 'Ahmad Fauzi',
        'logo' => $logo,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->actingAs($bendahara)->get('/pengaturan/profil')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Profile')
            ->has('users.0.name')
            ->has('users.0.role')
            ->has('users.0.position')
        );

    $profile->refresh();
    expect($profile->name)->toBe('SD Muhammadiyah Harapan');
    expect($profile->logo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($profile->logo_path);
});

test('FR-MST-04: pengaturan umum dan seeder produksi default ocr_enabled=false serta threshold 100000', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@sekolah.sch.id')->firstOrFail();
    $bendaharaUtama = User::query()->where('email', 'bendahara@sekolah.sch.id')->firstOrFail();
    $bendaharaCadangan = User::query()->where('email', 'bendahara2@sekolah.sch.id')->firstOrFail();
    $pembaca = User::query()->where('email', 'pembaca@sekolah.sch.id')->firstOrFail();

    expect($admin->role)->toBe(UserRole::Admin);
    expect($admin->is_active)->toBeTrue();
    expect($bendaharaUtama->role)->toBe(UserRole::Bendahara);
    expect($bendaharaUtama->is_active)->toBeTrue();
    expect($bendaharaCadangan->role)->toBe(UserRole::Bendahara);
    expect($bendaharaCadangan->is_active)->toBeTrue();
    expect($pembaca->role)->toBe(UserRole::Pembaca);
    expect($pembaca->is_active)->toBeTrue();
    expect(User::query()->count())->toBe(4);

    $setting = AppSetting::query()->firstOrFail();
    expect($setting->ocr_enabled)->toBeFalse();
    expect($setting->receipt_required_threshold)->toBe(100000);
    expect($setting->cash_negative_policy)->toBe(CashNegativePolicy::Warn);
    expect($setting->max_scan_photos)->toBe(5);
    expect(config('ocr.gemini.timeout'))->toBeLessThanOrEqual(25);
});
