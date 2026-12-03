<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;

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
