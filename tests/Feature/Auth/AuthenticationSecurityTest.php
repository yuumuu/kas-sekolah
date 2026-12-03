<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

test('FR-AUTH-07: registrasi publik dinonaktifkan dan mengembalikan 404', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Penyusup',
        'email' => 'penyusup@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertNotFound();

    expect(User::where('email', 'penyusup@example.com')->exists())->toBeFalse();
});

test('FR-AUTH-01: pengguna aktif dapat login dengan kredensial valid dan last_login_at terisi', function () {
    $user = User::factory()->bendahara()->create([
        'password' => Hash::make('rahasia123'),
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'rahasia123',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

test('FR-AUTH-02: percobaan login gagal dibatasi setelah 5 kali', function () {
    $user = User::factory()->bendahara()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'salah-terus',
        ])->assertSessionHasErrors('email');
    }

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'salah-terus',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('FR-AUTH-08: akun nonaktif ditolak saat login dan sesi aktif langsung dikeluarkan', function () {
    $inactiveUser = User::factory()->inactive()->create([
        'password' => Hash::make('password123'),
    ]);

    $this->post('/login', [
        'email' => $inactiveUser->email,
        'password' => 'password123',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    // Simulasikan sesi sedang berjalan lalu akun dinonaktifkan bendahara
    $activeUser = User::factory()->pembaca()->create();
    $this->actingAs($activeUser)->get('/dashboard')->assertOk();

    $activeUser->update(['is_active' => false]);

    $this->actingAs($activeUser)
        ->get('/dashboard')
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

test('FR-AUTH-03: halaman lupa kata sandi dapat diakses dan token reset bekerja', function () {
    $this->get('/forgot-password')->assertOk();

    $user = User::factory()->bendahara()->create();
    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'sandi-baru-123',
        'password_confirmation' => 'sandi-baru-123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('sandi-baru-123', $user->fresh()->password))->toBeTrue();
});

test('NFR-03: header keamanan diterapkan pada respons web', function () {
    $response = $this->get('/login');

    $response->assertOk();
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});
