# Changelog — Buku Kas Sekolah

Seluruh perubahan penting pada repositori ini dicatat berdasarkan milestone implementasi.

## [0.3.0-m3] — 2026-12-25 (Milestone 3: Laporan Multi-Template, PDF/Excel, Tutup Periode, & Audit Log)

### Ditambahkan
- **Dependensi Baru**: `barryvdh/laravel-dompdf ^3.1` (`v3.1.2`) dan `maatwebsite/excel ^4.0` (`4.0.8`, `phpoffice/phpspreadsheet 5.13.0`), kompatibel Laravel 13 & PHP ≥ 8.3 (`config.platform.php = 8.3.0`).
- **Layanan Domain**:
  - `ReportTemplateService`: CRUD, duplikasi, set default, dan proteksi minimal satu template default (`FR-MST-06`, `BR-11`).
  - `AccountingPeriodService`: daftar 12 bulan dengan agregasi transaksi portabel MariaDB/MySQL, tutup & buka kembali periode dengan alasan wajib dan audit trail (`FR-AUD-01`, `FR-AUD-02`, `BR-04`).
  - `ReportService`: penyusun data laporan bulanan tunggal dari `LedgerService` (kop dengan logo base64 data URI, saldo awal, rincian, rekap kategori, rekap akun, rekap arus sumber dana tanpa saldo berjalan `BR-10`, daftar nomor bukti `FR-RPT-06`, blok tanda tangan `FR-RPT-03`).
- **Ekspor PDF & Excel**: view Blade `resources/views/reports/monthly-pdf.blade.php` (CSS 2.1 A4 DomPDF) dan workbook multi-sheet `MonthlyReportExport` (`Ringkasan`, `Rincian Transaksi`, `Daftar Bukti`) sesuai API strict typing Laravel Excel 4.x.
- **Controller & Route**: `ReportController`, `AuditLogController`, `Settings\ReportTemplateController`, `Settings\AccountingPeriodController`, beserta rute `/laporan/bulanan`, `/laporan/bulanan/export`, `/audit-log`, `/pengaturan/template/*`, dan `/pengaturan/periode/*`.
- **Antarmuka Vue 3 + TS (Attio)**: pembaruan `AppLayout.vue` (`G` lalu `L`/`A`) dan `SettingsLayout.vue`, serta halaman `reports/Monthly.vue` (cetak *forced-light*, unduh PDF & Excel), `audit/Index.vue`, `settings/ReportTemplates.vue`, dan `settings/Periods.vue`.
- **Pengujian Otomatis**: `MonthlyReportTest.php` (verifikasi angka web, PDF, dan sel Excel PhpSpreadsheet identik), `ReportTemplateManagementTest.php`, `AccountingPeriodTest.php`, dan `AuditLogPageTest.php`.
- **Dokumentasi**: pembaruan `docs/business-rules.md`, `docs/traceability.md`, `docs/architecture.md`, `docs/testing.md`, dan `docs/adr/004-dompdf-dan-laravel-excel.md`.

## [0.2.0-m2] — 2026-12-25 (Milestone 2: Transaksi, Bukti Privat, Buku Kas, & Dashboard)

### Ditambahkan
- **Enum & Model**: `TransactionType`, `TransactionStatus`, `TransactionSource` (PHP 8.3 Backed Enum) beserta cast & helper pada model `Transaction`.
- **Layanan Domain Inti**:
  - `LedgerService`: sumber tunggal saldo & arus kas (`FR-LED-01..05`, Lampiran B, `BR-01..03`), memakai dua `SUM` positif terpisah (aman `UNSIGNED BIGINT` MySQL 8 & MariaDB), rekap saldo per akun tanpa N+1, grafik mingguan & tren 6 bulan, serta simulasi risiko Kas Tunai negatif (`BR-06`).
  - `AttachmentService`: validasi ukuran & MIME asli (`finfo` + magic bytes `%PDF-`), nama acak UUID di disk privat `private_proofs`, hapus EXIF gambar via GD (`NFR-04`), unduh terotorisasi dengan header `X-Content-Type-Options: nosniff` (`BR-09`), dan proteksi hapus bukti terakhir (`BR-13`).
  - `TransactionService`: tambah/ubah/void dengan `DB::transaction()` & `lockForUpdate()` berurutan ID (`NFR-08`), validasi `BR-01`, `BR-04` (periode lama & baru), `BR-05`, `BR-06`, `BR-08`, `BR-10`, `BR-13`, peringatan duplikat non-blocking `FR-TRX-07`, serta pencatatan `AuditLog` (`FR-AUD-03`).
- **Controller, FormRequest & Route**: `LedgerController`, `TransactionController`, `AttachmentController`, pembaruan `DashboardController`, `Store/Update/VoidTransactionRequest`, serta rute `/buku-kas`, `/kas-masuk`, `/kas-keluar`, `/transactions/*` (tanpa rute `DELETE`), dan `/attachments/*`.
- **Antarmuka Presisi Attio (Vue 3 + TS)**: pembaruan sidebar & tooltip pintasan (`G` lalu `D/I/O/B/S`), `PeriodAccountFilterBar.vue`, `TransactionForm.vue` (reaktif `BR-13`, catatan `BR-14`, pemeriksaan duplikat & kas negatif), `Dashboard.vue` (4 kartu KPI, grafik mingguan/6 bulan, saldo per akun), `ledger/Index.vue` (header 3-tingkat, sticky bottom summary bar `36px`, catatan Lampiran B), serta `transactions/{Create,Edit,Show}.vue`.
- **DemoSeeder**: 16 transaksi realistis lintas 2 bulan, file bukti PNG privat hasil GD, `ocr_enabled = true` khusus demo (`DatabaseSeeder` produksi tetap `false`).
- **Pengujian Otomatis**: `LedgerServiceTest.php`, `TransactionManagementTest.php`, `AttachmentSecurityTest.php`, dan `transactionRules.test.ts`.
- **Dokumentasi**: `docs/business-rules.md`, `docs/traceability.md`, `docs/testing.md`, serta pembaruan `docs/architecture.md` dan `docs/README.md`.

## [0.1.1-m1] — 2026-12-25 (Upgrade Laravel 13 + Laravel Boost)

### Diubah
- Upgrade framework dari Laravel 12 ke **Laravel 13 (`^13.0`)**, `laravel/tinker` ke `^3.0`, **Pest 4 (`^4.4`)**, `pestphp/pest-plugin-laravel` ke `^4.0`, dan **PHPUnit 12 (`^12.5`)**.
- Memasang **Laravel Boost (`laravel/boost ^2.0`)** sebagai dependensi pengembangan (`--dev`) untuk konteks MCP (`php artisan boost:mcp`) dan pedoman koding Laravel 13.
- Mempertahankan `config.platform.php = "8.3.0"` (Laravel 13 mensyaratkan minimal **PHP 8.3**; tidak mendukung PHP 8.2).
- Memperbarui `docs/architecture.md` dan `docs/README.md`.

## [0.1.0-m1] — 2026-12-25 (Milestone 1: Fondasi)

### Ditambahkan
- Scaffolding **Laravel 12** + **Vue 3** + **TypeScript** + **Inertia.js** + **Tailwind CSS** (`laravel/vue-starter-kit:^1.0.2`).
- Konfigurasi target **PHP 8.3** (`config.platform.php: "8.3.0"`), zona waktu `Asia/Jakarta`, locale `id`, collation `utf8mb4_unicode_ci` (kompatibel MySQL 8 & MariaDB), antrean `database`, disk privat `private_proofs`, dan `config/ocr.php` (`gemini.timeout` maksimal `25` detik, `execution_mode = queue`, model dari env).
- **13 migrasi tabel domain** sesuai SRS v0.3 (+ kolom `receipt_type` di `ocr_scans`), 5 PHP 8.3 Backed Enums, 13 Eloquent Models, Factories, dan `DatabaseSeeder` aman produksi (`ocr_enabled = false`).
- **Keamanan & Autentikasi**: registrasi publik dimatikan (`FR-AUTH-07`), rate limiting login (`FR-AUTH-02`), middleware `EnsureUserIsActive` (`FR-AUTH-08`), middleware `SecurityHeadersMiddleware` (`NFR-03`), dan `UserManagementService` (blokir nonaktif diri sendiri & bendahara aktif terakhir — `FR-AUTH-04`).
- **Policies (`FR-AUTH-05`, Lampiran A)** untuk seluruh entitas domain.
- **Layanan & CRUD Master Data**: Profil Sekolah (`FR-MST-03`, sanitasi logo GD), Pengaturan Umum (`FR-MST-04`), Pengguna & alias `/pengaturan/pembaca` (`FR-AUTH-04`), Akun Kas (`FR-MST-01`, kunci saldo awal & tanggal **`BR-12`** termasuk saat ada transaksi `void`), Kategori (`FR-MST-02`, **`BR-07`**), dan Sumber Dana (`FR-MST-05`, **`BR-07`**).
- **Antarmuka Presisi Attio**: token warna Light/Dark + *forced-light* `@media print`, Header tipis, sidebar dengan tooltip pintasan keyboard `[G] lalu [K]`, komponen `<AppIcon>` dinamis berbasis **`@icons-d2/vue`** (default **Sticker**, opsi **Solar Bold Duotone**, **Vadivam**, **Pixelarticons**), dan utilitas format `id-ID` (`NFR-14`).
- **Pengujian Otomatis**: Pest (terhadap MySQL `kas_sekolah_test`) dan Vitest + Vue Test Utils.
- **Dokumentasi**: `docs/README.md`, `docs/architecture.md`, `docs/database.md`, ADR-001 s.d. ADR-005 (melengkapi ADR-006 dan `docs/design.md`).
