<?php

use App\Models\Account;
use App\Models\FundSource;
use App\Models\SchoolProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests away from presentation page', function () {
    $this->get('/presentasi')->assertRedirect('/login');
});

it('renders presentation deck with live school and financial data for admin, bendahara, and pembaca', function (string $factoryState) {
    SchoolProfile::query()->create([
        'name' => 'SD Harapan Bangsa',
        'address' => 'Jl. Pendidikan No. 10',
        'treasurer_name' => 'Siti Aminah, S.Pd.',
        'principal_name' => 'Drs. Hendra Wijaya',
    ]);
    Account::factory()->create(['name' => 'Kas Tunai', 'is_active' => true]);
    FundSource::factory()->create(['name' => 'BOS Reguler', 'is_active' => true]);

    $user = User::factory()->{$factoryState}()->create();

    $this->actingAs($user)
        ->get('/presentasi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('presentation/Index')
            ->where('school.name', 'SD Harapan Bangsa')
            ->has('period')
            ->has('period_label')
            ->has('financial.opening_balance')
            ->has('financial.closing_balance')
            ->has('financial.monthly_cashflow', 6)
            ->has('budget.overall_pct')
            ->has('metrics.total_transactions')
            ->has('metrics.total_attachments')
            ->has('metrics.roles.admin')
            ->has('metrics.roles.bendahara')
            ->has('metrics.roles.pembaca')
        );
})->with(['admin', 'bendahara', 'pembaca']);
