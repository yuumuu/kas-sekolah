<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('bendahara dan pembaca dapat membuka halaman profil dan preferensi terpadu /profil', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();

    $this->actingAs($bendahara)
        ->get('/profil')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profile/Index')
            ->where('initialTab', 'account')
        );

    $this->actingAs($pembaca)
        ->get('/profil?tab=preferences')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profile/Index')
            ->where('initialTab', 'preferences')
        );

    $this->actingAs($pembaca)
        ->get('/settings/appearance')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profile/Index')
            ->where('initialTab', 'preferences')
        );

    $this->actingAs($pembaca)
        ->get('/settings/password')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profile/Index')
            ->where('initialTab', 'security')
        );
});
