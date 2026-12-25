<?php

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\ReportTemplate;
use App\Models\SchoolProfile;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\ReportService;
use App\Services\ReportTemplateService;
use App\Services\TransactionService;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    SchoolProfile::query()->firstOrCreate(
        ['id' => 1],
        [
            'name' => 'SD Muhammadiyah Harapan',
            'address' => 'Jl. Pendidikan No. 45, Yogyakarta',
            'treasurer_name' => 'Siti Rahmawati',
            'principal_name' => 'Ahmad Fauzi',
        ],
    );

    ReportTemplate::query()->firstOrCreate(
        ['name' => 'Template Standar Sekolah'],
        [
            'is_default' => true,
            'config' => ReportTemplateService::defaultConfig(),
        ],
    );
});

function seedSampleReportTransactions(User $actor): array
{
    $bank = Account::factory()->create(['name' => 'Rekening Sekolah', 'type' => AccountType::Bank, 'opening_balance' => 10000000, 'opening_date' => '2026-01-01']);
    $cash = Account::factory()->create(['name' => 'Kas Tunai', 'type' => AccountType::Cash, 'opening_balance' => 2000000, 'opening_date' => '2026-01-01']);
    $inCat = Category::factory()->income()->create(['name' => 'Dana BOS']);
    $outCat = Category::factory()->expense()->create(['name' => 'ATK & Perlengkapan']);
    $bos = FundSource::factory()->create(['name' => 'BOS']);
    $spp = FundSource::factory()->create(['name' => 'SPP']);

    // Transaksi bulan sebelumnya (membentuk saldo awal 2026-12 = 12.000.000 + 1.000.000 = 13.000.000)
    Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $inCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::In, 'trx_date' => '2026-11-10', 'amount' => 1000000,
        'description' => 'Saldo sebelumnya', 'created_by' => $actor->id,
    ]);

    // Transaksi bulan 2026-12
    Transaction::factory()->create([
        'account_id' => $bank->id, 'category_id' => $inCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::In, 'trx_date' => '2026-12-03', 'amount' => 5000000,
        'description' => 'Pencairan BOS', 'reference_no' => 'BKM-2612-001', 'created_by' => $actor->id,
    ]);
    $outTrx = Transaction::factory()->create([
        'account_id' => $cash->id, 'category_id' => $outCat->id, 'fund_source_id' => $spp->id,
        'type' => TransactionType::Out, 'trx_date' => '2026-12-05', 'amount' => 750000,
        'description' => 'Pembelian kertas HVS', 'reference_no' => 'BKK-2612-001', 'created_by' => $actor->id,
    ]);
    Transaction::factory()->voided('Duplikat')->create([
        'account_id' => $cash->id, 'category_id' => $outCat->id, 'fund_source_id' => $bos->id,
        'type' => TransactionType::Out, 'trx_date' => '2026-12-06', 'amount' => 500000,
        'description' => 'Transaksi batal', 'reference_no' => 'BKK-VOID', 'created_by' => $actor->id,
    ]);

    Attachment::query()->create([
        'transaction_id' => $outTrx->id,
        'sort_order' => 0,
        'disk' => 'private_proofs',
        'path' => 'dummy/nota.png',
        'original_name' => 'nota-hvs.png',
        'mime' => 'image/png',
        'size' => 1024,
        'sha256' => hash('sha256', 'dummy'),
        'uploaded_by' => $actor->id,
    ]);

    return compact('bank', 'cash', 'bos', 'spp');
}

test('FR-RPT-01, FR-RPT-02, FR-RPT-03, FR-RPT-06 & BR-10: laporan bulanan web lengkap dan dapat diakses bendahara maupun pembaca', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pembaca = User::factory()->pembaca()->create();
    seedSampleReportTransactions($bendahara);

    $expectedClosing = app(LedgerService::class)->getLedger('2026-12', null)['closing_balance'];
    expect($expectedClosing)->toBe(17250000);

    foreach ([$bendahara, $pembaca] as $actor) {
        $this->actingAs($actor)
            ->get('/laporan/bulanan?period=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/Monthly')
                ->where('report.school.name', 'SD Muhammadiyah Harapan')
                ->where('report.summary.opening_balance', 13000000)
                ->where('report.summary.total_in', 5000000)
                ->where('report.summary.total_out', 750000)
                ->where('report.summary.closing_balance', 17250000)
                ->where('report.signers.left_name', 'Ahmad Fauzi')
                ->where('report.signers.right_name', 'Siti Rahmawati')
                ->has('report.category_recap', 2)
                ->has('report.account_recap', 2)
                ->has('report.fund_source_recap', 2)
                ->has('report.attachment_list', 2)
            );
    }

    // BR-10: pastikan item rekap sumber dana tidak membawa kolom running_balance
    $report = app(ReportService::class)->buildMonthlyReport('2026-12');
    foreach ($report['fund_source_recap'] as $item) {
        expect($item)->toHaveKeys(['fund_source_id', 'fund_source_name', 'count', 'total_in', 'total_out', 'net_flow']);
        expect($item)->not->toHaveKey('running_balance');
    }
});

test('FR-RPT-05 & BR-11: ekspor PDF dan Excel menghasilkan berkas valid dengan angka identik tampilan web', function () {
    $bendahara = User::factory()->bendahara()->create();
    seedSampleReportTransactions($bendahara);

    $report = app(ReportService::class)->buildMonthlyReport('2026-12');

    // Verifikasi konten HTML PDF memuat angka identik
    $pdfHtml = view('reports.monthly-pdf', ['report' => $report])->render();
    expect($pdfHtml)->toContain('Rp13.000.000');
    expect($pdfHtml)->toContain('Rp5.000.000');
    expect($pdfHtml)->toContain('Rp750.000');
    expect($pdfHtml)->toContain('Rp17.250.000');

    // Verifikasi response download PDF valid
    $pdfResponse = $this->actingAs($bendahara)
        ->get('/laporan/bulanan/export?format=pdf&period=2026-12')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    expect(substr((string) $pdfResponse->getContent(), 0, 5))->toBe('%PDF-');

    // Verifikasi response download Excel valid dan angka sel identik
    $excelResponse = $this->actingAs($bendahara)
        ->get('/laporan/bulanan/export?format=excel&period=2026-12')
        ->assertOk();

    $filePath = $excelResponse->baseResponse->getFile()->getPathname();
    $spreadsheet = IOFactory::load($filePath);

    $summarySheet = $spreadsheet->getSheetByName('Ringkasan');
    expect($summarySheet)->not->toBeNull();
    expect((int) $summarySheet->getCell('B9')->getValue())->toBe(13000000);
    expect((int) $summarySheet->getCell('B10')->getValue())->toBe(5000000);
    expect((int) $summarySheet->getCell('B11')->getValue())->toBe(750000);
    expect((int) $summarySheet->getCell('B12')->getValue())->toBe(17250000);

    $trxSheet = $spreadsheet->getSheetByName('Rincian Transaksi');
    expect($trxSheet)->not->toBeNull();
    $lastRow = $trxSheet->getHighestRow();
    expect((int) $trxSheet->getCell("I{$lastRow}")->getValue())->toBe(5000000);
    expect((int) $trxSheet->getCell("J{$lastRow}")->getValue())->toBe(750000);
    expect((int) $trxSheet->getCell("K{$lastRow}")->getValue())->toBe(17250000);

    $attachmentSheet = $spreadsheet->getSheetByName('Daftar Bukti');
    expect($attachmentSheet)->not->toBeNull();
    expect($attachmentSheet->getHighestRow())->toBe(3); // 1 header + 2 baris bukti
});

test('ekspor PDF mendukung orientasi landscape & portrait, watermark, nomor halaman, dan halaman lampiran gambar', function () {
    Storage::fake('private_proofs');
    $bendahara = User::factory()->bendahara()->create();
    seedSampleReportTransactions($bendahara);

    // Simpan berkas PNG nyata untuk diuji pada halaman lampiran foto PDF
    $im = imagecreatetruecolor(120, 80);
    ob_start();
    imagepng($im);
    $png = (string) ob_get_clean();
    imagedestroy($im);
    Storage::disk('private_proofs')->put('dummy/nota.png', $png);

    $cfg = ReportTemplateService::defaultConfig();
    $cfg['watermark_enabled'] = true;
    $cfg['watermark_text'] = 'ARSIP RESMI';
    $cfg['watermark_opacity'] = 12;
    $cfg['header_align'] = 'center';
    $cfg['header_text'] = 'NPSN 20401234';
    $cfg['show_attachment_images'] = true;
    $cfg['show_page_numbers'] = true;
    $cfg['page_number_position'] = 'center';

    $tpl = ReportTemplate::query()->create([
        'name' => 'Template Lengkap',
        'is_default' => false,
        'config' => $cfg,
    ]);

    $report = app(ReportService::class)->buildMonthlyReport('2026-12', null, $tpl->id, true);
    expect($report['attachment_images'])->toHaveCount(1);

    $html = view('reports.monthly-pdf', ['report' => $report, 'orientation' => 'portrait'])->render();
    expect($html)->toContain('ARSIP RESMI');
    expect($html)->toContain('NPSN 20401234');
    expect($html)->toContain('LAMPIRAN FOTO BUKTI TRANSAKSI');
    expect($html)->toContain('size: A4 portrait');

    foreach (['landscape', 'portrait'] as $orientation) {
        $resp = $this->actingAs($bendahara)
            ->get("/laporan/bulanan/export?format=pdf&period=2026-12&template_id={$tpl->id}&orientation={$orientation}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        expect(substr((string) $resp->getContent(), 0, 5))->toBe('%PDF-');
    }
});

test('penomoran bukti otomatis mengisi BKK/BKM berurutan saat reference_no dikosongkan', function () {
    $date = '2026-12-15';
    $first = TransactionService::generateReferenceNo('BKK', $date);
    expect($first)->toBe('BKK-2612-001');

    $bendahara = User::factory()->bendahara()->create();
    $cash = Account::factory()->create(['type' => AccountType::Cash, 'opening_balance' => 1000000, 'opening_date' => '2026-01-01']);
    $cat = Category::factory()->expense()->create();
    $fund = FundSource::factory()->create();

    Transaction::factory()->create([
        'account_id' => $cash->id,
        'category_id' => $cat->id,
        'fund_source_id' => $fund->id,
        'type' => TransactionType::Out,
        'trx_date' => $date,
        'amount' => 50000,
        'reference_no' => 'BKK-2612-001',
        'created_by' => $bendahara->id,
    ]);

    $second = TransactionService::generateReferenceNo('BKK', $date);
    expect($second)->toBe('BKK-2612-002');
});

test('FR-RPT-07 & BR-11: mengganti template hanya mengubah tampilan, angka ringkasan tetap identik', function () {
    $bendahara = User::factory()->bendahara()->create();
    seedSampleReportTransactions($bendahara);

    $customConfig = ReportTemplateService::defaultConfig();
    $customConfig['title'] = 'LAPORAN DANA KOMITE';
    $customConfig['show_void_transactions'] = true;
    $customConfig['show_attachment_list'] = false;

    $customTemplate = ReportTemplate::query()->create([
        'name' => 'Format Komite',
        'is_default' => false,
        'config' => $customConfig,
    ]);

    $defaultReport = app(ReportService::class)->buildMonthlyReport('2026-12');
    $customReport = app(ReportService::class)->buildMonthlyReport('2026-12', null, $customTemplate->id);

    expect($customReport['config']['title'])->toBe('LAPORAN DANA KOMITE');
    expect($customReport['transactions'])->toHaveCount(3); // termasuk void
    expect($defaultReport['transactions'])->toHaveCount(2); // tanpa void
    expect($customReport['summary'])->toBe($defaultReport['summary']);
});
