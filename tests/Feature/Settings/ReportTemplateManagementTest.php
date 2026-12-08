<?php

use App\Models\ReportTemplate;
use App\Models\User;
use App\Services\ReportTemplateService;

test('FR-MST-06: bendahara dapat CRUD, duplikasi, dan set default template; pembaca ditolak 403', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();

    $default = ReportTemplate::query()->create([
        'name' => 'Standar',
        'is_default' => true,
        'config' => ReportTemplateService::defaultConfig(),
    ]);

    // Pembaca ditolak
    $this->actingAs($pembaca)->get('/pengaturan/template')->assertForbidden();
    $this->actingAs($pembaca)->post('/pengaturan/template', [
        'name' => 'Hack',
        'config' => ReportTemplateService::defaultConfig(),
    ])->assertForbidden();

    // Bendahara dapat mengakses & membuat template baru
    $this->actingAs($bendahara)->get('/pengaturan/template')->assertOk();

    $config = ReportTemplateService::defaultConfig();
    $config['title'] = 'LAPORAN BOS';
    $this->actingAs($bendahara)->post('/pengaturan/template', [
        'name' => 'Format BOS',
        'is_default' => false,
        'config' => $config,
    ])->assertRedirect();

    $bos = ReportTemplate::query()->where('name', 'Format BOS')->firstOrFail();
    expect($bos->is_default)->toBeFalse();
    expect($bos->config['title'])->toBe('LAPORAN BOS');

    // Duplikasi
    $this->actingAs($bendahara)->post("/pengaturan/template/{$bos->id}/duplicate")->assertRedirect();
    $copy = ReportTemplate::query()->where('name', 'Format BOS (Salinan)')->firstOrFail();
    expect($copy->is_default)->toBeFalse();

    // Tidak dapat menghapus template default
    $this->actingAs($bendahara)
        ->delete("/pengaturan/template/{$default->id}")
        ->assertSessionHasErrors('template');
    expect(ReportTemplate::find($default->id))->not->toBeNull();

    // Set default pindah ke Format BOS
    $this->actingAs($bendahara)->patch("/pengaturan/template/{$bos->id}/default")->assertRedirect();
    expect($bos->fresh()->is_default)->toBeTrue();
    expect($default->fresh()->is_default)->toBeFalse();

    // Sekarang salinan dan default lama boleh dihapus
    $this->actingAs($bendahara)->delete("/pengaturan/template/{$copy->id}")->assertRedirect();
    $this->actingAs($bendahara)->delete("/pengaturan/template/{$default->id}")->assertRedirect();
    expect(ReportTemplate::query()->count())->toBe(1);
});
