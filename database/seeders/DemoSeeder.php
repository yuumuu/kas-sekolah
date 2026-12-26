<?php

namespace Database\Seeders;

use App\Enums\BudgetPeriodType;
use App\Enums\CategoryType;
use App\Enums\OcrScanStatus;
use App\Enums\ReceiptType;
use App\Enums\TransactionSource;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\OcrScan;
use App\Models\SchoolProfile;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AccountingPeriodService;
use App\Services\AuditService;
use App\Services\BudgetService;
use App\Services\TransferService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeder data contoh realistis untuk pengembangan dan demo lokal.
 * Mengaktifkan ocr_enabled=true khusus lingkungan demo; produksi tetap memakai DatabaseSeeder (false).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $setting = AppSetting::query()->firstOrFail();
        $setting->update(['ocr_enabled' => true]);

        // Perbarui nama & jabatan pengguna serta profil sekolah demo agar terasa realistis tanpa mengubah email/sandi.
        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->first();
        $admin?->update(['name' => 'Agus Setiawan, S.Kom.', 'position' => 'Administrator Sistem']);

        $bendahara = User::query()->where('email', 'bendahara@sekolah.sch.id')->firstOrFail();
        $bendahara->update(['name' => 'Siti Aminah, S.Pd.', 'position' => 'Bendahara Utama']);

        $bendahara2 = User::query()->where('email', 'bendahara2@sekolah.sch.id')->firstOrFail();
        $bendahara2->update(['name' => 'Rudi Hartono, S.E.', 'position' => 'Bendahara Cadangan']);

        $pembaca = User::query()->where('email', 'pembaca@sekolah.sch.id')->firstOrFail();
        $pembaca->update(['name' => 'Drs. Hendra Wijaya', 'position' => 'Kepala Sekolah']);

        SchoolProfile::query()->whereKey(1)->update([
            'name' => 'SD Muhammadiyah Harapan',
            'address' => 'Jl. Pendidikan No. 45, Sleman, Yogyakarta',
            'treasurer_name' => 'Siti Aminah, S.Pd.',
            'principal_name' => 'Drs. Hendra Wijaya',
        ]);

        if (Transaction::query()->exists()) {
            return;
        }

        $today = CarbonImmutable::now('Asia/Jakarta');
        $twoMonthsAgo = $today->subMonthsNoOverflow(2)->startOfMonth();
        $prevMonth = $today->subMonthNoOverflow()->startOfMonth();
        $currMonth = $today->startOfMonth();
        $openingDate = $today->startOfYear()->min($twoMonthsAgo)->format('Y-m-d');

        $bank = Account::query()->where('name', 'Rekening Sekolah')->firstOrFail();
        $cash = Account::query()->where('name', 'Kas Tunai')->firstOrFail();
        $bank->update(['opening_balance' => 24500000, 'opening_date' => $openingDate]);
        $cash->update(['opening_balance' => 3800000, 'opening_date' => $openingDate]);

        $auditService = app(AuditService::class);
        $transferService = app(TransferService::class);
        $periodService = app(AccountingPeriodService::class);
        $budgetService = app(BudgetService::class);

        $sources = FundSource::query()->pluck('id', 'name');
        $inCats = Category::query()->where('type', CategoryType::In->value)->pluck('id', 'name');
        $outCats = Category::query()->where('type', CategoryType::Out->value)->pluck('id', 'name');

        $currDay = (int) $today->format('j');
        $dc = fn (int $targetDay): string => $currMonth->day(max(1, min($targetDay, $currDay)))->format('Y-m-d');
        $dp = fn (int $targetDay): string => $prevMonth->day(max(1, min($targetDay, $prevMonth->daysInMonth)))->format('Y-m-d');
        $dt = fn (int $targetDay): string => $twoMonthsAgo->day(max(1, min($targetDay, $twoMonthsAgo->daysInMonth)))->format('Y-m-d');

        $pTwo = $twoMonthsAgo->format('ym');
        $pPrev = $prevMonth->format('ym');
        $pCurr = $currMonth->format('ym');

        $threshold = (int) $setting->receipt_required_threshold;
        $createdByRef = [];

        $entries = [
            // --- 2 bulan lalu (akan ditutup sebagai arsip) ---
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $dt(2), 'actor' => $bendahara,
                'amount' => 18500000, 'category_id' => $inCats['Dana BOS'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pencairan Dana BOS tahap triwulan berjalan', 'counterparty' => 'Dinas Pendidikan Kab. Sleman', 'reference_no' => "BKM-{$pTwo}-001",
            ],
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $dt(5), 'actor' => $bendahara2,
                'amount' => 4200000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP harian kelas 1 sampai 6 (14 siswa)', 'counterparty' => 'Wali Murid', 'reference_no' => "BKM-{$pTwo}-002",
            ],
            [
                'account' => $bank, 'type' => TransactionType::Out, 'trx_date' => $dt(8), 'actor' => $bendahara,
                'amount' => 1920000, 'category_id' => $outCats['Listrik & Internet'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pembayaran tagihan listrik PLN dan internet sekolah', 'counterparty' => 'PLN & Telkom IndiHome', 'reference_no' => "BKK-{$pTwo}-001",
                'receipt_items' => [
                    ['name' => 'Tagihan Listrik PLN Daya 5500 VA', 'qty' => 1, 'unit_price' => 1345000],
                    ['name' => 'Langganan IndiHome Sekolah 100 Mbps', 'qty' => 1, 'unit_price' => 575000],
                ],
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dt(11), 'actor' => $bendahara2,
                'amount' => 785000, 'category_id' => $outCats['ATK & Perlengkapan'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pembelian kertas HVS, tinta printer, dan spidol kelas', 'counterparty' => 'Toko ATK Harapan Jaya', 'reference_no' => "BKK-{$pTwo}-002",
                'receipt_items' => [
                    ['name' => 'Kertas HVS A4 75gr (rim)', 'qty' => 8, 'unit_price' => 55000],
                    ['name' => 'Tinta Epson 003 Set Warna', 'qty' => 1, 'unit_price' => 245000],
                    ['name' => 'Spidol Snowman Whiteboard (dus)', 'qty' => 1, 'unit_price' => 100000],
                ],
            ],
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $dt(15), 'actor' => $bendahara,
                'amount' => 2750000, 'category_id' => $inCats['Sumbangan Komite'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Setoran iuran pengembangan kegiatan dari komite', 'counterparty' => 'Komite Sekolah', 'reference_no' => "BKM-{$pTwo}-003",
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dt(19), 'actor' => $bendahara,
                'amount' => 260000, 'category_id' => $outCats['Konsumsi Rapat'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Konsumsi rapat koordinasi dewan guru awal bulan', 'counterparty' => 'Katering Bu Rahma', 'reference_no' => "BKK-{$pTwo}-003",
                'receipt_items' => [
                    ['name' => 'Snack kotak guru dan staf', 'qty' => 20, 'unit_price' => 10000],
                    ['name' => 'Air mineral galon isi ulang', 'qty' => 3, 'unit_price' => 20000],
                ],
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dt(23), 'actor' => $bendahara2,
                'amount' => 1150000, 'category_id' => $outCats['Pemeliharaan Sarana'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Perbaikan kran wudhu dan pengecatan ulang pagar depan', 'counterparty' => 'TB Sumber Rezeki', 'reference_no' => "BKK-{$pTwo}-004",
                'receipt_items' => [
                    ['name' => 'Cat eksterior 5 kg', 'qty' => 2, 'unit_price' => 310000],
                    ['name' => 'Kran air kuningan 1/2 inch', 'qty' => 6, 'unit_price' => 55000],
                    ['name' => 'Kuas, rol cat, dan thinner', 'qty' => 1, 'unit_price' => 200000],
                ],
            ],

            // --- Bulan lalu ---
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $dp(2), 'actor' => $bendahara,
                'amount' => 12500000, 'category_id' => $inCats['Dana BOS'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pencairan Dana BOS operasional bulanan', 'counterparty' => 'Dinas Pendidikan Kab. Sleman', 'reference_no' => "BKM-{$pPrev}-001",
            ],
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $dp(4), 'actor' => $bendahara2,
                'amount' => 3600000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP harian kelas 1 sampai 6 (12 siswa)', 'counterparty' => 'Wali Murid', 'reference_no' => "BKM-{$pPrev}-002",
            ],
            [
                'account' => $bank, 'type' => TransactionType::Out, 'trx_date' => $dp(7), 'actor' => $bendahara,
                'amount' => 1875000, 'category_id' => $outCats['Listrik & Internet'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Tagihan listrik PLN dan internet IndiHome sekolah', 'counterparty' => 'PLN & Telkom IndiHome', 'reference_no' => "BKK-{$pPrev}-001",
                'receipt_items' => [
                    ['name' => 'Tagihan Listrik PLN', 'qty' => 1, 'unit_price' => 1300000],
                    ['name' => 'Tagihan Internet IndiHome', 'qty' => 1, 'unit_price' => 575000],
                ],
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dp(10), 'actor' => $bendahara,
                'amount' => 640000, 'category_id' => $outCats['ATK & Perlengkapan'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Penggandaan soal penilaian harian dan map arsip', 'counterparty' => 'Fotokopi & ATK Prima', 'reference_no' => "BKK-{$pPrev}-002",
                'receipt_items' => [
                    ['name' => 'Fotokopi soal penilaian harian', 'qty' => 1600, 'unit_price' => 300],
                    ['name' => 'Map snelhecter plastik (pak)', 'qty' => 4, 'unit_price' => 40000],
                ],
            ],
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $dp(14), 'actor' => $bendahara,
                'amount' => 2400000, 'category_id' => $inCats['Sumbangan Komite'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Setoran rutin komite untuk kegiatan ekstrakurikuler', 'counterparty' => 'Komite Sekolah', 'reference_no' => "BKM-{$pPrev}-003",
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dp(18), 'actor' => $bendahara2,
                'amount' => 920000, 'category_id' => $outCats['Kegiatan Siswa'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Pendaftaran dan konsumsi lomba pramuka tingkat kecamatan', 'counterparty' => 'Kwarran Kec. Depok', 'reference_no' => "BKK-{$pPrev}-003",
                'receipt_items' => [
                    ['name' => 'Biaya pendaftaran regu (2 regu)', 'qty' => 2, 'unit_price' => 200000],
                    ['name' => 'Konsumsi makan siang peserta', 'qty' => 26, 'unit_price' => 20000],
                ],
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dp(21), 'actor' => $bendahara,
                'amount' => 145000, 'category_id' => $outCats['Konsumsi Rapat'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Snack dan minuman rapat wali kelas', 'counterparty' => 'Toko Kue Melati', 'reference_no' => "BKK-{$pPrev}-004",
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dp(24), 'actor' => $bendahara2,
                'amount' => 185000, 'category_id' => $outCats['Pengeluaran Lain-lain'], 'fund_source_id' => $sources['Lainnya'],
                'description' => 'Pembelian perlengkapan P3K ruang UKS dan materai', 'counterparty' => 'Apotek Sehat Sentosa', 'reference_no' => "BKK-{$pPrev}-005",
            ],
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $dp(27), 'actor' => $bendahara,
                'amount' => 2100000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP harian kelas 1 sampai 6 (7 siswa)', 'counterparty' => 'Wali Murid', 'reference_no' => "BKM-{$pPrev}-004",
            ],

            // --- Bulan ini ---
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $dc(2), 'actor' => $bendahara2,
                'amount' => 2700000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP harian kelas 1 sampai 6 (9 siswa)', 'counterparty' => 'Wali Murid', 'reference_no' => "BKM-{$pCurr}-001",
            ],
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $dc(3), 'actor' => $bendahara,
                'amount' => 3500000, 'category_id' => $inCats['Donasi'], 'fund_source_id' => $sources['Donasi'],
                'description' => 'Donasi alumni angkatan 2010 untuk rak buku perpustakaan', 'counterparty' => 'Ikatan Alumni Harapan', 'reference_no' => "BKM-{$pCurr}-002",
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dc(5), 'actor' => $bendahara,
                'amount' => 545000, 'category_id' => $outCats['ATK & Perlengkapan'], 'fund_source_id' => $sources['BOS'],
                'source' => TransactionSource::Ocr,
                'description' => 'Pembelian kertas HVS, buku absensi, dan spidol kelas', 'counterparty' => 'Toko ATK Harapan Jaya', 'reference_no' => "BKK-{$pCurr}-001",
                'receipt_items' => [
                    ['name' => 'Kertas HVS A4 75gr (rim)', 'qty' => 6, 'unit_price' => 55000],
                    ['name' => 'Buku absensi kelas sampul tebal', 'qty' => 5, 'unit_price' => 27000],
                    ['name' => 'Spidol whiteboard hitam (dus)', 'qty' => 1, 'unit_price' => 110000],
                ],
                'discount' => 30000,
                'tax' => 0,
                'subtotal' => 575000,
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dc(5), 'actor' => $bendahara2,
                'amount' => 185000, 'category_id' => $outCats['Konsumsi Rapat'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Kopi, teh, dan jajanan kunjungan pengawas sekolah', 'counterparty' => 'Toko Kue Melati', 'reference_no' => "BKK-{$pCurr}-002",
                'receipt_items' => [
                    ['name' => 'Paket snack box pengawas', 'qty' => 12, 'unit_price' => 12500],
                    ['name' => 'Minuman botol dan gelas', 'qty' => 1, 'unit_price' => 35000],
                ],
            ],
            [
                'account' => $bank, 'type' => TransactionType::Out, 'trx_date' => $dc(9), 'actor' => $bendahara,
                'amount' => 1910000, 'category_id' => $outCats['Listrik & Internet'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Tagihan listrik PLN dan internet IndiHome bulan berjalan', 'counterparty' => 'PLN & Telkom IndiHome', 'reference_no' => "BKK-{$pCurr}-003",
                'receipt_items' => [
                    ['name' => 'Tagihan Listrik PLN', 'qty' => 1, 'unit_price' => 1335000],
                    ['name' => 'Tagihan Internet IndiHome', 'qty' => 1, 'unit_price' => 575000],
                ],
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dc(11), 'actor' => $bendahara,
                'amount' => 1380000, 'category_id' => $outCats['Pemeliharaan Sarana'], 'fund_source_id' => $sources['Donasi'],
                'source' => TransactionSource::Ocr,
                'description' => 'Perbaikan lampu LED dan penggantian kipas angin kelas 4B', 'counterparty' => 'CV Sinar Teknik Elektronik', 'reference_no' => "BKK-{$pCurr}-004",
                'receipt_items' => [
                    ['name' => 'Kipas angin dinding 16 inch', 'qty' => 2, 'unit_price' => 425000],
                    ['name' => 'Lampu LED Phillips 18W', 'qty' => 8, 'unit_price' => 45000],
                    ['name' => 'Jasa instalasi listrik', 'qty' => 1, 'unit_price' => 170000],
                ],
                'discount' => 0,
                'tax' => 0,
                'subtotal' => 1380000,
            ],
            [
                'account' => $bank, 'type' => TransactionType::In, 'trx_date' => $dc(14), 'actor' => $bendahara,
                'amount' => 2100000, 'category_id' => $inCats['Sumbangan Komite'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Penerimaan iuran komite kegiatan siswa bulan ini', 'counterparty' => 'Komite Sekolah', 'reference_no' => "BKM-{$pCurr}-003",
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dc(16), 'actor' => $bendahara2,
                'amount' => 1250000, 'category_id' => $outCats['Kegiatan Siswa'], 'fund_source_id' => $sources['Komite'],
                'description' => 'Transportasi dan pendaftaran lomba cerdas cermat siswa', 'counterparty' => 'Panitia Kecamatan Depok', 'reference_no' => "BKK-{$pCurr}-005",
                'receipt_items' => [
                    ['name' => 'Sewa kendaraan antar-jemput peserta', 'qty' => 1, 'unit_price' => 750000],
                    ['name' => 'Biaya pendaftaran dan sertifikat', 'qty' => 1, 'unit_price' => 500000],
                ],
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dc(18), 'actor' => $bendahara,
                'amount' => 315000, 'category_id' => $outCats['ATK & Perlengkapan'], 'fund_source_id' => $sources['BOS'],
                'description' => 'Pembelian toner printer ruang guru', 'counterparty' => 'Toko Komputer Nusantara', 'reference_no' => "BKK-{$pCurr}-006",
                'receipt_items' => [
                    ['name' => 'Toner Cartridge LaserJet CF283A', 'qty' => 1, 'unit_price' => 315000],
                ],
                'revisions' => [
                    'old' => [
                        'amount' => 285000,
                        'description' => 'Beli tinta printer',
                        'counterparty' => 'Toko Nusantara',
                    ],
                ],
            ],
            [
                'account' => $cash, 'type' => TransactionType::In, 'trx_date' => $dc(19), 'actor' => $bendahara,
                'amount' => 1800000, 'category_id' => $inCats['SPP'], 'fund_source_id' => $sources['SPP'],
                'description' => 'Penerimaan SPP harian kelas 1 sampai 6 (6 siswa)', 'counterparty' => 'Wali Murid', 'reference_no' => "BKM-{$pCurr}-004",
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dc(20), 'actor' => $bendahara2,
                'amount' => 240000, 'category_id' => $outCats['Pengeluaran Lain-lain'], 'fund_source_id' => $sources['Lainnya'],
                'description' => 'Pembelian materai tempel 10.000 (20 lembar)', 'counterparty' => 'Kantor Pos Depok', 'reference_no' => "BKK-{$pCurr}-007",
                'status' => TransactionStatus::Void,
                'void_reason' => 'Tercatat dua kali, kuitansi asli sudah masuk transaksi tanggal 18',
            ],
            [
                'account' => $cash, 'type' => TransactionType::Out, 'trx_date' => $dc(21), 'actor' => $bendahara,
                'amount' => 95000, 'category_id' => $outCats['Pengeluaran Lain-lain'], 'fund_source_id' => $sources['Lainnya'],
                'description' => 'Biaya kirim berkas laporan dinas dan parkir', 'counterparty' => 'Kurir Lokal', 'reference_no' => "BKK-{$pCurr}-008",
            ],
        ];

        foreach ($entries as $entry) {
            $status = $entry['status'] ?? TransactionStatus::Posted;
            $source = $entry['source'] ?? TransactionSource::Manual;
            $actor = $entry['actor'];

            $trx = Transaction::query()->create([
                'account_id' => $entry['account']->id,
                'category_id' => $entry['category_id'],
                'fund_source_id' => $entry['fund_source_id'],
                'type' => $entry['type'],
                'trx_date' => $entry['trx_date'],
                'amount' => $entry['amount'],
                'description' => $entry['description'],
                'counterparty' => $entry['counterparty'],
                'reference_no' => $entry['reference_no'],
                'status' => $status,
                'source' => $source,
                'void_reason' => $entry['void_reason'] ?? null,
                'voided_at' => $status === TransactionStatus::Void ? now()->subHours(5) : null,
                'voided_by' => $status === TransactionStatus::Void ? $bendahara->id : null,
                'created_by' => $actor->id,
                'updated_by' => isset($entry['revisions']) ? $bendahara->id : null,
            ]);

            $createdByRef[$entry['reference_no']] = $trx;

            $attachment = null;
            if ($entry['type'] === TransactionType::Out && $threshold > 0 && $entry['amount'] >= $threshold) {
                $attachment = $this->attachReceiptImage(
                    $trx,
                    $actor,
                    $entry['receipt_items'] ?? [],
                    $entry['discount'] ?? 0,
                    $entry['tax'] ?? 0,
                );

                // Tambahkan foto lampiran kedua untuk beberapa transaksi bulan ini agar efek stack Galeri Bukti langsung terlihat.
                if (in_array($entry['reference_no'], ["BKK-{$pCurr}-001", "BKK-{$pCurr}-004"], true)) {
                    $extraBinary = $this->renderReceiptPng(
                        storeName: (string) ($trx->counterparty ?: 'Toko Rekanan Sekolah'),
                        date: $trx->trx_date->format('d/m/Y'),
                        referenceNo: $trx->reference_no.'-B',
                        items: [
                            ['name' => 'Lembar lanjutan / kwitansi serah terima barang', 'qty' => 1, 'unit_price' => $trx->amount],
                        ],
                        discount: 0,
                        tax: 0,
                        total: $trx->amount,
                    );
                    $extraPath = 'receipts/'.Str::uuid().'.png';
                    Storage::disk('private_proofs')->put($extraPath, $extraBinary);

                    Attachment::query()->create([
                        'transaction_id' => $trx->id,
                        'ocr_scan_id' => null,
                        'sort_order' => 1,
                        'disk' => 'private_proofs',
                        'path' => $extraPath,
                        'original_name' => 'serah-terima-'.strtolower((string) $trx->reference_no).'.png',
                        'mime' => 'image/png',
                        'size' => strlen($extraBinary),
                        'sha256' => hash('sha256', $extraBinary),
                        'uploaded_by' => $actor->id,
                    ]);
                }
            }

            // Buat catatan riwayat perubahan awal
            $initialSnapshot = [
                'trx_date' => $trx->trx_date->format('Y-m-d'),
                'type' => $trx->type->value,
                'amount' => isset($entry['revisions']) ? $entry['revisions']['old']['amount'] : $trx->amount,
                'description' => isset($entry['revisions']) ? $entry['revisions']['old']['description'] : $trx->description,
                'counterparty' => isset($entry['revisions']) ? $entry['revisions']['old']['counterparty'] : $trx->counterparty,
                'reference_no' => $trx->reference_no,
                'status' => TransactionStatus::Posted->value,
                'source' => $trx->source->value,
            ];

            $auditService->record(
                actor: $actor,
                entity: $trx,
                action: 'transaction.created',
                newValues: $initialSnapshot,
                ip: '127.0.0.1',
            );

            // Bila ada revisi, catat diff nyata agar tampilan Riwayat Perubahan informatif
            if (isset($entry['revisions'])) {
                $updatedSnapshot = $initialSnapshot;
                $updatedSnapshot['amount'] = $trx->amount;
                $updatedSnapshot['description'] = $trx->description;
                $updatedSnapshot['counterparty'] = $trx->counterparty;

                $auditService->record(
                    actor: $bendahara,
                    entity: $trx,
                    action: 'transaction.updated',
                    oldValues: $initialSnapshot,
                    newValues: $updatedSnapshot,
                    ip: '127.0.0.1',
                );
            }

            if ($status === TransactionStatus::Void) {
                $auditService->record(
                    actor: $bendahara,
                    entity: $trx,
                    action: 'transaction.voided',
                    oldValues: ['status' => TransactionStatus::Posted->value],
                    newValues: ['status' => TransactionStatus::Void->value, 'void_reason' => $trx->void_reason],
                    ip: '127.0.0.1',
                );
            }

            // Buat data Pindai Kuitansi terkonfirmasi untuk transaksi bersumber OCR
            if ($source === TransactionSource::Ocr) {
                $items = array_map(
                    fn (array $item): array => [
                        'name' => $item['name'],
                        'qty' => $item['qty'],
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $item['qty'] * $item['unit_price'],
                    ],
                    $entry['receipt_items'] ?? [],
                );

                $scan = OcrScan::query()->create([
                    'user_id' => $actor->id,
                    'status' => OcrScanStatus::Confirmed,
                    'engine' => 'gemini',
                    'engine_version' => 'gemini-2.5-flash',
                    'receipt_type' => ReceiptType::NotaCetak,
                    'is_handwritten' => false,
                    'raw_text' => strtoupper((string) $trx->counterparty).' TOTAL '.$trx->amount,
                    'result_json' => [
                        'date' => $trx->trx_date->format('Y-m-d'),
                        'total' => $trx->amount,
                        'vendor' => $trx->counterparty,
                        'subtotal' => $entry['subtotal'] ?? $trx->amount,
                        'discount' => $entry['discount'] ?? 0,
                        'tax' => $entry['tax'] ?? 0,
                        'receipt_type' => ReceiptType::NotaCetak->value,
                        'is_handwritten' => false,
                        'has_receipt_keywords' => true,
                        'low_confidence_fields' => [],
                        'keyword_warning' => false,
                        'suggest_manual' => false,
                        'notes' => null,
                        'items' => $items,
                    ],
                    'confidence_json' => [
                        'date' => 0.96,
                        'total' => 0.94,
                        'vendor' => 0.92,
                    ],
                    'processing_ms' => 1180,
                    'confirmed_transaction_id' => $trx->id,
                ]);

                if ($attachment !== null) {
                    $attachment->update(['ocr_scan_id' => $scan->id]);
                }
            }
        }

        // --- 1 draf pindai kuitansi menunggu pemeriksaan (untuk demo verifikasi & zoom foto) ---
        $draftDate = $dc(min(22, $currDay));
        $draftItems = [
            ['name' => 'Kertas karton manila (lembar)', 'qty' => 15, 'unit_price' => 4500],
            ['name' => 'Lem kertas cair besar', 'qty' => 4, 'unit_price' => 18000],
            ['name' => 'Gunting stainless sedang', 'qty' => 3, 'unit_price' => 22000],
            ['name' => 'Isolasi bening 1 inch', 'qty' => 6, 'unit_price' => 9500],
        ];
        $draftTotal = 262500;
        $draftScan = OcrScan::query()->create([
            'user_id' => $bendahara->id,
            'status' => OcrScanStatus::NeedsReview,
            'engine' => 'gemini',
            'engine_version' => 'gemini-2.5-flash',
            'receipt_type' => ReceiptType::Struk,
            'is_handwritten' => false,
            'raw_text' => "TOKO ATK CAHAYA ILMU\nTGL {$draftDate}\nTOTAL RP 262.500",
            'result_json' => [
                'date' => $draftDate,
                'total' => $draftTotal,
                'vendor' => 'Toko ATK Cahaya Ilmu',
                'subtotal' => 262500,
                'discount' => 0,
                'tax' => 0,
                'receipt_type' => ReceiptType::Struk->value,
                'is_handwritten' => false,
                'has_receipt_keywords' => true,
                'low_confidence_fields' => ['total'],
                'keyword_warning' => false,
                'suggest_manual' => false,
                'notes' => 'Angka total sedikit buram di bagian pojok kanan bawah.',
                'items' => array_map(
                    fn (array $item): array => [
                        'name' => $item['name'],
                        'qty' => $item['qty'],
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $item['qty'] * $item['unit_price'],
                    ],
                    $draftItems,
                ),
            ],
            'confidence_json' => [
                'date' => 0.95,
                'total' => 0.64,
                'vendor' => 0.91,
            ],
            'processing_ms' => 1420,
        ]);

        $this->attachScanDraftReceipt($draftScan, $bendahara, 'Toko ATK Cahaya Ilmu', $draftDate, $draftItems, $draftTotal);

        // --- 2 transaksi Transfer Antar Akun (tarik tunai operasional) ---
        $transferService->create([
            'trx_date' => $dp(5),
            'from_account_id' => $bank->id,
            'to_account_id' => $cash->id,
            'fund_source_id' => $sources['BOS'],
            'amount' => 3000000,
            'description' => 'Tarik tunai operasional bulanan dari Rekening Sekolah',
            'reference_no' => "TRF-{$pPrev}-001",
            'confirm_negative_cash' => true,
        ], [], $bendahara, '127.0.0.1');

        $transferService->create([
            'trx_date' => $dc(4),
            'from_account_id' => $bank->id,
            'to_account_id' => $cash->id,
            'fund_source_id' => $sources['BOS'],
            'amount' => 2500000,
            'description' => 'Tarik tunai kebutuhan belanja ATK dan kegiatan',
            'reference_no' => "TRF-{$pCurr}-001",
            'confirm_negative_cash' => true,
        ], [], $bendahara, '127.0.0.1');

        // --- Tutup periode 2 bulan lalu sebagai arsip ---
        $periodService->close($twoMonthsAgo->format('Y-m'), $bendahara, '127.0.0.1');

        // --- Anggaran Bulanan (bulan ini) & Tahunan untuk memperlihatkan status Aman, Mendekati, Terlampaui ---
        $currPeriodKey = $currMonth->format('Y-m');
        $currYearKey = $currMonth->format('Y');

        $monthlyBudgets = [
            ['category' => 'ATK & Perlengkapan', 'amount' => 1500000, 'notes' => 'Belanja ATK dan penggandaan soal bulanan'],
            ['category' => 'Listrik & Internet', 'amount' => 2100000, 'notes' => 'Batas rutin tagihan PLN dan IndiHome'],
            ['category' => 'Pemeliharaan Sarana', 'amount' => 1200000, 'notes' => 'Perbaikan ringan ruang kelas'],
            ['category' => 'Kegiatan Siswa', 'amount' => 1500000, 'notes' => 'Lomba, pramuka, dan kegiatan sekolah'],
            ['category' => 'Konsumsi Rapat', 'amount' => 500000, 'notes' => 'Rapat guru dan kunjungan tamu'],
        ];

        foreach ($monthlyBudgets as $b) {
            $budgetService->upsert([
                'category_id' => $outCats[$b['category']],
                'period_type' => BudgetPeriodType::Monthly->value,
                'period_key' => $currPeriodKey,
                'amount' => $b['amount'],
                'notes' => $b['notes'],
            ], $bendahara, '127.0.0.1');
        }

        $yearlyBudgets = [
            ['category' => 'ATK & Perlengkapan', 'amount' => 18000000, 'notes' => 'Pagu tahunan perlengkapan belajar'],
            ['category' => 'Listrik & Internet', 'amount' => 24000000, 'notes' => 'Pagu tahunan utilitas sekolah'],
            ['category' => 'Pemeliharaan Sarana', 'amount' => 15000000, 'notes' => 'Perawatan gedung dan kelas'],
            ['category' => 'Kegiatan Siswa', 'amount' => 16000000, 'notes' => 'Ekstrakurikuler dan kompetisi'],
        ];

        foreach ($yearlyBudgets as $b) {
            $budgetService->upsert([
                'category_id' => $outCats[$b['category']],
                'period_type' => BudgetPeriodType::Yearly->value,
                'period_key' => $currYearKey,
                'amount' => $b['amount'],
                'notes' => $b['notes'],
            ], $bendahara, '127.0.0.1');
        }
    }

    /**
     * @param  array<int, array{name: string, qty: int, unit_price: int}>  $items
     */
    private function attachReceiptImage(
        Transaction $transaction,
        User $actor,
        array $items = [],
        int $discount = 0,
        int $tax = 0,
    ): Attachment {
        $binary = $this->renderReceiptPng(
            storeName: (string) ($transaction->counterparty ?: 'Toko Rekanan Sekolah'),
            date: $transaction->trx_date->format('d/m/Y'),
            referenceNo: (string) ($transaction->reference_no ?? '#'.$transaction->id),
            items: $items,
            discount: $discount,
            tax: $tax,
            total: $transaction->amount,
        );

        $path = 'receipts/'.Str::uuid().'.png';
        Storage::disk('private_proofs')->put($path, $binary);

        return Attachment::query()->create([
            'transaction_id' => $transaction->id,
            'ocr_scan_id' => null,
            'sort_order' => 0,
            'disk' => 'private_proofs',
            'path' => $path,
            'original_name' => 'nota-'.strtolower((string) $transaction->reference_no).'.png',
            'mime' => 'image/png',
            'size' => strlen($binary),
            'sha256' => hash('sha256', $binary),
            'uploaded_by' => $actor->id,
        ]);
    }

    /**
     * @param  array<int, array{name: string, qty: int, unit_price: int}>  $items
     */
    private function attachScanDraftReceipt(
        OcrScan $scan,
        User $actor,
        string $storeName,
        string $dateYmd,
        array $items,
        int $total,
    ): void {
        $formattedDate = CarbonImmutable::createFromFormat('Y-m-d', $dateYmd, 'Asia/Jakarta')->format('d/m/Y');
        $binary = $this->renderReceiptPng(
            storeName: $storeName,
            date: $formattedDate,
            referenceNo: 'NOTA-'.$scan->id,
            items: $items,
            discount: 0,
            tax: 0,
            total: $total,
        );

        $path = 'scans/'.Str::uuid().'.png';
        Storage::disk('private_proofs')->put($path, $binary);

        Attachment::query()->create([
            'transaction_id' => null,
            'ocr_scan_id' => $scan->id,
            'sort_order' => 0,
            'disk' => 'private_proofs',
            'path' => $path,
            'original_name' => 'foto-nota-cahaya-ilmu.png',
            'mime' => 'image/png',
            'size' => strlen($binary),
            'sha256' => hash('sha256', $binary),
            'uploaded_by' => $actor->id,
        ]);
    }

    /**
     * Render struk toko sederhana yang tampak realistis (tanpa tulisan DEMO).
     *
     * @param  array<int, array{name: string, qty: int, unit_price: int}>  $items
     */
    private function renderReceiptPng(
        string $storeName,
        string $date,
        string $referenceNo,
        array $items,
        int $discount,
        int $tax,
        int $total,
    ): string {
        $width = 480;
        $lineHeight = 26;
        $extraRows = max(1, count($items)) + ($discount > 0 ? 1 : 0) + ($tax > 0 ? 1 : 0);
        $height = 240 + ($extraRows * $lineHeight);

        $image = imagecreatetruecolor($width, $height);
        $paper = imagecolorallocate($image, 253, 252, 248);
        $border = imagecolorallocate($image, 212, 212, 204);
        $ink = imagecolorallocate($image, 32, 34, 38);
        $muted = imagecolorallocate($image, 102, 108, 118);
        $accent = imagecolorallocate($image, 24, 90, 198);

        imagefilledrectangle($image, 0, 0, $width, $height, $paper);
        imagerectangle($image, 10, 10, $width - 10, $height - 10, $border);

        $y = 28;
        imagestring($image, 5, 28, $y, Str::limit($storeName, 34, ''), $ink);
        $y += 24;
        imagestring($image, 2, 28, $y, 'NOTA PEMBAYARAN / STRUK BELANJA', $accent);
        $y += 24;
        imagestring($image, 3, 28, $y, "Tanggal : {$date}", $muted);
        $y += 18;
        imagestring($image, 3, 28, $y, "No. Nota: {$referenceNo}", $muted);
        $y += 22;
        imageline($image, 28, $y, $width - 28, $y, $border);
        $y += 14;

        if ($items === []) {
            imagestring($image, 3, 28, $y, 'Pembayaran sesuai kuitansi terlampir', $ink);
            imagestring($image, 3, $width - 140, $y, 'Rp '.number_format($total, 0, ',', '.'), $ink);
            $y += $lineHeight;
        } else {
            foreach ($items as $item) {
                $subtotal = $item['qty'] * $item['unit_price'];
                $label = Str::limit($item['qty'].'x '.$item['name'], 32, '');
                $priceText = 'Rp '.number_format($subtotal, 0, ',', '.');
                imagestring($image, 3, 28, $y, $label, $ink);
                $xPrice = max(310, $width - 28 - (strlen($priceText) * 7));
                imagestring($image, 3, $xPrice, $y, $priceText, $ink);
                $y += $lineHeight;
            }
        }

        if ($discount > 0) {
            $discText = '-Rp '.number_format($discount, 0, ',', '.');
            imagestring($image, 3, 28, $y, 'Diskon', $muted);
            imagestring($image, 3, max(310, $width - 28 - (strlen($discText) * 7)), $y, $discText, $muted);
            $y += $lineHeight;
        }

        if ($tax > 0) {
            $taxText = '+Rp '.number_format($tax, 0, ',', '.');
            imagestring($image, 3, 28, $y, 'PPN / Pajak', $muted);
            imagestring($image, 3, max(310, $width - 28 - (strlen($taxText) * 7)), $y, $taxText, $muted);
            $y += $lineHeight;
        }

        $y += 4;
        imageline($image, 28, $y, $width - 28, $y, $ink);
        $y += 14;
        $totalText = 'Rp '.number_format($total, 0, ',', '.');
        imagestring($image, 5, 28, $y, 'TOTAL BAYAR', $ink);
        imagestring($image, 5, max(270, $width - 28 - (strlen($totalText) * 9)), $y, $totalText, $accent);
        $y += 38;
        imagestring($image, 2, 28, $y, 'Terima kasih atas kunjungan Anda.', $muted);

        ob_start();
        imagepng($image, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return $binary;
    }
}
