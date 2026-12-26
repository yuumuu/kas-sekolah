<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\CashNegativePolicy;
use App\Enums\CategoryType;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\ReportTemplate;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder aman produksi.
     * Catatan penting: ocr_enabled bawaan produksi WAJIB false sampai sekolah
     * menyetujui pengiriman gambar kuitansi ke Gemini API (PRD Bagian 12 #2).
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@sekolah.sch.id'],
            [
                'name' => 'Admin Sistem',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'position' => 'Administrator Sistem',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'bendahara@sekolah.sch.id'],
            [
                'name' => 'Bendahara Utama',
                'password' => Hash::make('password'),
                'role' => UserRole::Bendahara,
                'position' => 'Bendahara Utama',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'bendahara2@sekolah.sch.id'],
            [
                'name' => 'Bendahara Cadangan',
                'password' => Hash::make('password'),
                'role' => UserRole::Bendahara,
                'position' => 'Bendahara Cadangan',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'pembaca@sekolah.sch.id'],
            [
                'name' => 'Kepala Sekolah',
                'password' => Hash::make('password'),
                'role' => UserRole::Pembaca,
                'position' => 'Kepala Sekolah',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        SchoolProfile::query()->firstOrCreate(
            ['id' => 1],
            [
                'name' => 'SD Muhammadiyah Harapan',
                'address' => 'Jl. Pendidikan No. 45, Yogyakarta',
                'logo_path' => null,
                'treasurer_name' => 'Bendahara Utama',
                'principal_name' => 'Kepala Sekolah',
            ],
        );

        AppSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'receipt_required_threshold' => 100000,
                'max_upload_size_mb' => 10,
                'max_scan_photos' => 5,
                'cash_negative_policy' => CashNegativePolicy::Warn,
                'allow_future_transaction_date' => false,
                'ocr_enabled' => false,
                'ocr_draft_retention_days' => 14,
            ],
        );

        $openingDate = now()->startOfYear()->format('Y-m-d');

        Account::query()->firstOrCreate(
            ['name' => 'Rekening Sekolah'],
            [
                'type' => AccountType::Bank,
                'opening_balance' => 0,
                'opening_date' => $openingDate,
                'is_active' => true,
            ],
        );

        Account::query()->firstOrCreate(
            ['name' => 'Kas Tunai'],
            [
                'type' => AccountType::Cash,
                'opening_balance' => 0,
                'opening_date' => $openingDate,
                'is_active' => true,
            ],
        );

        foreach (['BOS', 'SPP', 'Komite', 'Donasi', 'Lainnya'] as $sourceName) {
            FundSource::query()->firstOrCreate(
                ['name' => $sourceName],
                ['is_active' => true],
            );
        }

        $incomeCategories = [
            'Dana BOS',
            'SPP',
            'Sumbangan Komite',
            'Donasi',
            'Penerimaan Lain-lain',
            'Transfer Masuk',
        ];
        foreach ($incomeCategories as $name) {
            Category::query()->firstOrCreate(
                ['name' => $name, 'type' => CategoryType::In],
                ['parent_id' => null, 'is_active' => true],
            );
        }

        $expenseCategories = [
            'ATK & Perlengkapan' => 'atk, kertas, hvs, spidol, pulpen, tinta, printer, fotokopi, fotocopy, buku, map, amplop, alat tulis, gramedia',
            'Konsumsi Rapat' => 'konsumsi, snack, makan, minum, katering, catering, kue, nasi, kotak, warung, restoran, kafe, kopi, teh, air mineral',
            'Listrik & Internet' => 'listrik, pln, token, internet, wifi, indihome, telkom, pulsa, kuota, pdam, air',
            'Pemeliharaan Sarana' => 'servis, service, perbaikan, cat, semen, kayu, paku, bangunan, material, lampu, bohlam, ac, tukang, kebersihan, sapu, pel',
            'Kegiatan Siswa' => 'lomba, ekskul, ekstrakurikuler, pramuka, olahraga, piala, sertifikat, spanduk, banner, transport, sewa, studi, karya wisata',
            'Pengeluaran Lain-lain' => 'meterai, materai, parkir, bensin, bbm, administrasi, biaya',
            'Transfer Keluar' => null,
        ];
        foreach ($expenseCategories as $name => $defaultKeywords) {
            $category = Category::query()->firstOrCreate(
                ['name' => $name, 'type' => CategoryType::Out],
                ['parent_id' => null, 'keywords' => $defaultKeywords, 'is_active' => true],
            );

            if ($category->keywords === null && $defaultKeywords !== null) {
                $category->update(['keywords' => $defaultKeywords]);
            }
        }

        ReportTemplate::query()->firstOrCreate(
            ['name' => 'Template Standar Sekolah'],
            [
                'is_default' => true,
                'config' => [
                    'title' => 'LAPORAN KAS BULANAN',
                    'subtitle' => 'Penerimaan dan Pengeluaran Kas Sekolah',
                    'show_logo' => true,
                    'show_opening_balance' => true,
                    'show_transactions' => true,
                    'show_void_transactions' => false,
                    'show_category_recap' => true,
                    'show_account_recap' => true,
                    'show_fund_source_recap' => true,
                    'show_attachment_list' => true,
                    'left_signer_label' => "Mengetahui,\nKepala Sekolah",
                    'left_signer_name' => '',
                    'right_signer_label' => 'Bendahara Sekolah',
                    'right_signer_name' => '',
                    'footer_note' => '',
                ],
            ],
        );
    }
}
