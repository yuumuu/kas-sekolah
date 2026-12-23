<?php

use App\Enums\CashNegativePolicy;
use App\Models\AppNotification;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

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
            'ocr_enabled' => true,
            'ocr_draft_retention_days' => 14,
        ],
    );
    config()->set('ocr.driver', 'fake');
    config()->set('ocr.execution_mode', 'sync');
});

test('F2-M3 (A4): tutup dan buka kembali periode mengirim notifikasi ke seluruh pengguna aktif', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    $inactive = User::factory()->pembaca()->create(['is_active' => false]);

    $this->actingAs($bendahara)->post('/pengaturan/periode/close', [
        'period' => '2026-11',
    ])->assertRedirect();

    expect(AppNotification::query()->where('type', 'period_closed')->where('user_id', $bendahara->id)->exists())->toBeTrue();
    expect(AppNotification::query()->where('type', 'period_closed')->where('user_id', $pembaca->id)->exists())->toBeTrue();
    expect(AppNotification::query()->where('type', 'period_closed')->where('user_id', $inactive->id)->exists())->toBeFalse();

    $this->actingAs($bendahara)->post('/pengaturan/periode/reopen', [
        'period' => '2026-11',
        'reopen_reason' => 'Koreksi bukti hilang',
    ])->assertRedirect();

    expect(AppNotification::query()->where('type', 'period_reopened')->count())->toBe(2);
});

test('F2-M3 (A4): proses OCR mengirim notifikasi ocr_completed ke pengunggah', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();

    $this->actingAs($bendahara)->post('/scans', [
        'photos' => [UploadedFile::fake()->image('nota_test.png', 160, 160)],
    ])->assertRedirect();

    expect(AppNotification::query()->where('type', 'ocr_completed')->where('user_id', $bendahara->id)->exists())->toBeTrue();
    expect(AppNotification::query()->where('type', 'ocr_completed')->where('user_id', $pembaca->id)->exists())->toBeFalse();
});

test('F2-M3 (A4): halaman /notifikasi, tandai dibaca, tandai semua, dan proteksi lintas pengguna', function () {
    $userA = User::factory()->bendahara()->create();
    $userB = User::factory()->pembaca()->create();

    $notifA1 = AppNotification::query()->create([
        'user_id' => $userA->id,
        'type' => 'budget_warning',
        'severity' => 'warning',
        'title' => 'Notif A1',
        'message' => 'Pesan A1',
        'link_url' => '/anggaran',
    ]);
    $notifA2 = AppNotification::query()->create([
        'user_id' => $userA->id,
        'type' => 'period_closed',
        'severity' => 'info',
        'title' => 'Notif A2',
        'message' => 'Pesan A2',
    ]);
    $notifB = AppNotification::query()->create([
        'user_id' => $userB->id,
        'type' => 'period_closed',
        'severity' => 'info',
        'title' => 'Notif B',
        'message' => 'Pesan B',
    ]);

    // User A dapat melihat halaman notifikasi beserta jumlah unread
    $this->actingAs($userA)
        ->get('/notifikasi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/Index')
            ->where('unreadCount', 2)
            ->has('notifications.data', 2)
        );

    // User A ditolak (403) saat mencoba menandai notifikasi milik User B
    $this->actingAs($userA)
        ->post("/notifikasi/{$notifB->id}/read")
        ->assertForbidden();

    // User A menandai 1 notifikasi dibaca dengan redirect aman
    $this->actingAs($userA)
        ->post("/notifikasi/{$notifA1->id}/read", ['redirect_to' => '/anggaran'])
        ->assertRedirect('/anggaran');

    expect($notifA1->refresh()->isRead())->toBeTrue();
    expect($notifA2->refresh()->isRead())->toBeFalse();

    // User A menandai semua dibaca
    $this->actingAs($userA)
        ->post('/notifikasi/read-all')
        ->assertRedirect();

    expect($notifA2->refresh()->isRead())->toBeTrue();
    expect($notifB->refresh()->isRead())->toBeFalse();
});
