<?php

use App\Models\AuditLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('FR-AUD-03 & FR-AUD-04: bendahara dan pembaca dapat melihat dan memfilter halaman audit log', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();

    AuditLog::query()->create([
        'user_id' => $bendahara->id,
        'entity_type' => 'App\\Models\\Transaction',
        'entity_id' => 10,
        'action' => 'transaction.created',
        'new_values' => ['amount' => 100000],
        'ip' => '127.0.0.1',
        'created_at' => '2026-12-10 08:00:00',
    ]);
    AuditLog::query()->create([
        'user_id' => $pembaca->id,
        'entity_type' => 'App\\Models\\AccountingPeriod',
        'entity_id' => 1,
        'action' => 'accounting_period.closed',
        'new_values' => ['status' => 'closed'],
        'ip' => '127.0.0.1',
        'created_at' => '2026-12-15 10:00:00',
    ]);

    foreach ([$bendahara, $pembaca] as $actor) {
        $this->actingAs($actor)
            ->get('/audit-log')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('audit/Index')
                ->where('logs.total', 2)
                ->has('analytics.daily_activity', 14)
                ->has('analytics.action_breakdown', 4)
            );
    }

    // Filter berdasarkan aksi
    $this->actingAs($pembaca)
        ->get('/audit-log?action=transaction.created')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs.total', 1)
            ->where('logs.data.0.action', 'transaction.created')
        );

    // Filter berdasarkan rentang tanggal
    $this->actingAs($bendahara)
        ->get('/audit-log?date_from=2026-12-14&date_to=2026-12-16')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs.total', 1)
            ->where('logs.data.0.action', 'accounting_period.closed')
        );
});
