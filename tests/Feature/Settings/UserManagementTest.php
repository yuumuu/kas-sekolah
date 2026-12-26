<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('FR-AUTH-04: bendahara dapat menambah bendahara cadangan dan akun pembaca', function () {
    $bendahara = User::factory()->bendahara()->create();

    $this->actingAs($bendahara)->post('/pengaturan/pengguna', [
        'name' => 'Bendahara Cadangan',
        'email' => 'cadangan@sekolah.sch.id',
        'password' => 'password123',
        'role' => 'bendahara',
    ])->assertRedirect();

    $this->actingAs($bendahara)->post('/pengaturan/pengguna', [
        'name' => 'Kepala Sekolah',
        'email' => 'kepsek@sekolah.sch.id',
        'password' => 'password123',
        'role' => 'pembaca',
    ])->assertRedirect();

    expect(User::where('email', 'cadangan@sekolah.sch.id')->first()?->role)->toBe(UserRole::Bendahara);
    expect(User::where('email', 'kepsek@sekolah.sch.id')->first()?->role)->toBe(UserRole::Pembaca);
    expect(AuditLog::where('action', 'user.created')->count())->toBe(2);
});

test('FR-AUTH-04: bendahara tidak dapat menonaktifkan diri sendiri', function () {
    $bendahara = User::factory()->bendahara()->create();
    User::factory()->bendahara()->create();

    $this->actingAs($bendahara)
        ->patch("/pengaturan/pengguna/{$bendahara->id}/toggle-active")
        ->assertSessionHasErrors('is_active');

    expect($bendahara->fresh()->is_active)->toBeTrue();
});

test('FR-AUTH-04: tidak dapat menurunkan atau menonaktifkan bendahara aktif terakhir', function () {
    $onlyBendahara = User::factory()->bendahara()->create();

    $this->actingAs($onlyBendahara)
        ->put("/pengaturan/pengguna/{$onlyBendahara->id}", [
            'name' => $onlyBendahara->name,
            'email' => $onlyBendahara->email,
            'role' => 'pembaca',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('role');

    expect($onlyBendahara->fresh()->role)->toBe(UserRole::Bendahara);
});

test('FR-AUTH-04: bendahara dapat menonaktifkan bendahara cadangan bila masih ada bendahara aktif lain', function () {
    $primary = User::factory()->bendahara()->create();
    $backup = User::factory()->bendahara()->create();

    $this->actingAs($primary)
        ->patch("/pengaturan/pengguna/{$backup->id}/toggle-active")
        ->assertRedirect();

    expect($backup->fresh()->is_active)->toBeFalse();
});

test('jabatan pengguna disimpan, diperbarui, dan dipertahankan saat toggle aktif', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/pengaturan/pengguna', [
        'name' => 'Drs. Budi Santoso',
        'email' => 'budi@sekolah.sch.id',
        'password' => 'password123',
        'role' => 'pembaca',
        'position' => 'Kepala Sekolah',
    ])->assertRedirect();

    $created = User::query()->where('email', 'budi@sekolah.sch.id')->firstOrFail();
    expect($created->position)->toBe('Kepala Sekolah');

    $this->actingAs($admin)
        ->patch("/pengaturan/pengguna/{$created->id}/toggle-active")
        ->assertRedirect();

    expect($created->fresh()->is_active)->toBeFalse();
    expect($created->fresh()->position)->toBe('Kepala Sekolah');

    $this->actingAs($admin)
        ->put("/pengaturan/pengguna/{$created->id}", [
            'name' => 'Drs. Budi Santoso',
            'email' => 'budi@sekolah.sch.id',
            'role' => 'pembaca',
            'position' => 'Ketua Komite',
            'is_active' => true,
        ])->assertRedirect();

    expect($created->fresh()->position)->toBe('Ketua Komite');

    $this->actingAs($admin)
        ->get('/pengaturan/pengguna')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Users')
            ->has('users.0.position')
        );
});
