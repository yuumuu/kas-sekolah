<?php

use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\SchoolProfile;
use App\Models\User;

test('FR-AUTH-05 & Lampiran A: pembaca hanya bisa lihat dashboard dan ditolak 403 di seluruh pengaturan', function () {
    SchoolProfile::query()->create(['id' => 1, 'name' => 'SD Test']);
    AppSetting::query()->create(['id' => 1]);
    $pembaca = User::factory()->pembaca()->create();
    $account = Account::factory()->create();
    $category = Category::factory()->create();
    $fundSource = FundSource::factory()->create();

    $this->actingAs($pembaca)->get('/dashboard')->assertOk();

    $this->actingAs($pembaca)->get('/pengaturan/profil')->assertForbidden();
    $this->actingAs($pembaca)->post('/pengaturan/profil', ['name' => 'Retas'])->assertForbidden();

    $this->actingAs($pembaca)->get('/pengaturan/umum')->assertForbidden();
    $this->actingAs($pembaca)->put('/pengaturan/umum', [])->assertForbidden();

    $this->actingAs($pembaca)->get('/pengaturan/pengguna')->assertForbidden();
    $this->actingAs($pembaca)->get('/pengaturan/pembaca')->assertForbidden();
    $this->actingAs($pembaca)->post('/pengaturan/pengguna', [])->assertForbidden();

    $this->actingAs($pembaca)->get('/pengaturan/akun')->assertForbidden();
    $this->actingAs($pembaca)->put("/pengaturan/akun/{$account->id}", [])->assertForbidden();

    $this->actingAs($pembaca)->get('/pengaturan/kategori')->assertForbidden();
    $this->actingAs($pembaca)->put("/pengaturan/kategori/{$category->id}", [])->assertForbidden();

    $this->actingAs($pembaca)->get('/pengaturan/sumber-dana')->assertForbidden();
    $this->actingAs($pembaca)->put("/pengaturan/sumber-dana/{$fundSource->id}", [])->assertForbidden();
});

test('FR-AUTH-05: bendahara dapat mengakses seluruh halaman pengaturan M1 termasuk alias /pengaturan/pembaca', function () {
    SchoolProfile::query()->create(['id' => 1, 'name' => 'SD Test']);
    AppSetting::query()->create(['id' => 1]);
    $bendahara = User::factory()->bendahara()->create();

    $this->actingAs($bendahara)->get('/pengaturan/profil')->assertOk();
    $this->actingAs($bendahara)->get('/pengaturan/umum')->assertOk();
    $this->actingAs($bendahara)->get('/pengaturan/pengguna')->assertOk();
    $this->actingAs($bendahara)->get('/pengaturan/pembaca')->assertOk();
    $this->actingAs($bendahara)->get('/pengaturan/akun')->assertOk();
    $this->actingAs($bendahara)->get('/pengaturan/kategori')->assertOk();
    $this->actingAs($bendahara)->get('/pengaturan/sumber-dana')->assertOk();
});
