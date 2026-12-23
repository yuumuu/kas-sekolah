# Changelog — Buku Kas Sekolah

Seluruh perubahan penting pada repositori ini dicatat berdasarkan milestone implementasi.

## [0.7.0-f2m3] — 2026-12-26 (Fase 2 — F2-M3: Anggaran vs Realisasi & Notifikasi In-App)

### Ditambahkan
- **Skema, Enum, Model & Policy**:
  - Migrasi `2026_12_26_000003_create_budgets_and_notifications_tables` menambah tabel `budgets` (unik per `category_id, period_type, period_key`) dan `app_notifications` (dengan `dedupe_key`).
  - `BudgetPeriodType` (`monthly` \| `yearly`), model `Budget` & `AppNotification`, serta `BudgetPolicy` (pembaca hanya lihat, bendahara CRUD).
- **Layanan Domain & Pemicu Notifikasi**:
  - `AppNotificationService`: kirim notifikasi per pengguna/pengguna aktif dengan deduplikasi, ringkasan header, tandai dibaca & tandai semua dibaca.
  - `BudgetService`: ringkasan realisasi bulanan/tahunan dalam 1 query agregasi (tanpa `void` `BR-02` & tanpa `transfer` A2), daftar pengeluaran tanpa anggaran, upsert/delete dengan `AuditLog`, serta evaluasi peringatan ambang ≥ 80% (`budget_warning`) dan ≥ 100% (`budget_exceeded`).
  - Pemicu otomatis terhubung di `TransactionService` (`create`, `createFromOcrScan`, `update`), `AccountingPeriodService` (`close`, `reopen`), dan `ProcessOcrScanJob` (`ocr_completed`, `ocr_failed`), serta ringkasan notifikasi dibagikan melalui `HandleInertiaRequests`.
- **Request, Controller & Rute**: `StoreBudgetRequest`, `BudgetController` (`/anggaran`), dan `NotificationController` (`/notifikasi`).
- **Antarmuka UI-Kit**:
  - Lonceng notifikasi (`<Popover>`) dengan badge merah di top header & menu `Anggaran` (`G` lalu `N`) di `AppLayout.vue` dan `CommandPalette`.
  - Halaman baru `pages/budgets/Index.vue` (KPI, mode Bulanan/Tahunan, `<DataTable>`, `<UiProgress>`, daftar pengeluaran tanpa anggaran, modal CRUD).
  - Halaman baru `pages/notifications/Index.vue` (filter `Semua/Belum Dibaca`, tandai dibaca, `<UiPagination>`).
- **Pengujian Otomatis**: `tests/Feature/Budgets/BudgetManagementTest.php` dan `tests/Feature/Notifications/NotificationCenterTest.php`.
- **Dokumentasi**: pembaruan `docs/README.md`, `docs/database.md`, `docs/architecture.md`, dan `docs/testing.md`.

## [0.6.1-ui-hifi] — 2026-12-26 (Redesign UI/UX High-Fidelity: Shell, Kamera WebRTC, Profil Terpadu & UI-Kit)

### Ditambahkan & Diperbaiki
- **Fase A — Shell Global, Sidebar Independent Scroll, Toggle & Pemisahan Pengaturan**:
  - `useSidebarState.ts` + tombol lipat/buka sidebar (`236px` ↔ `60px`, pintasan `Ctrl+B`, persisten di `localStorage`) dengan `<Tooltip>` otomatis saat terlipat.
  - Sidebar desktop `sticky top-0 h-screen overflow-hidden` sehingga hanya area tengah daftar menu yang dapat di-scroll secara independen.
  - Mengganti kotak pasif `Menu cepat [G][B]` dengan `<UiCommandTrigger>` + `<CommandPalette>` (`Ctrl+K`).
  - Mengganti dropdown *Preferensi Ikon* di sidebar dengan `SidebarHelpfulBanner.vue` acak/kombinasi (status OCR, tips produktivitas, quote kas, info pembaca) dengan tombol acak ulang & tutup.
  - Memasang `<Breadcrumb>` di top header dan `<Toast>` global yang tersambung otomatis ke `flash.success` / `flash.error`.
  - Memisahkan **Data Master** (`Akun Kas`, `Kategori`, `Sumber Dana` — langsung 1 klik di sidebar, `Categories.vue` dilengkapi filter pill `Semua / Kas Masuk / Kas Keluar`) dari **Pengaturan Sekolah** (`SettingsLayout.vue` sub-sidebar vertikal 5 item administratif).
- **Fase B — Halaman Profil & Preferensi Terpadu (`/profil`) + Kamera Live WebRTC**:
  - Memperbaiki konflik `ProfileController` vs `SchoolProfileController` dengan halaman baru `pages/profile/Index.vue` (3 tab: **Profil Akun**, **Keamanan**, **Preferensi Sistem** dengan pratinjau langsung 4 paket ikon `@icons-d2/vue`, tema, kerapatan tabel, mode default sidebar, dan pintasan keyboard).
  - Menambah `CameraCaptureModal.vue` berbasis WebRTC `getUserMedia` (`facingMode: 'environment'`, ganti kamera, bingkai panduan, multi-jepret, pembersihan stream otomatis, dan fallback ke pemilih berkas).
  - Menambah `<Stepper>` 3 tahap pada `pages/scans/Create.vue` dan `pages/scans/Show.vue`.
- **Fase C — Relokasi CTA & Adopsi Komponen UI-Kit**:
  - Menghapus seluruh `<template #header-actions>` dari top header 44px; memindahkan seluruh CTA halaman ke **Page Action Bar** di dalam konten (`Dashboard`, `transactions/{Create,Edit,Show,Transfer}`, `scans/{Create,Show}`).
  - Mengadopsi `<Breadcrumb>` di seluruh halaman utama, `<DocumentStamp>` (`BATAL` & `PERIODE TERTUTUP`), `<Timeline>` pada Riwayat Perubahan detail transaksi, `<DateRangePicker>` & `<UiPagination>` di Audit Log, serta tautan pintas kontekstual **Kelola Tutup Periode** di Laporan Bulanan.
- **Pengujian Baru**: `useSidebarState.test.ts`, `CameraCaptureModal.test.ts`, dan `ProfilePreferencesPageTest.php`.

## [0.6.0-f2m2] — 2026-12-26 (Fase 2 — F2-M2: Item/Pajak/Diskon OCR & Saran Kategori)

### Ditambahkan
- **Skema & Pengaturan Kata Kunci Kategori (`FR-OCR-13`)**:
  - Migrasi `2026_12_26_000002_add_keywords_to_categories_table` menambahkan kolom `keywords TEXT NULL` pada tabel `categories`.
  - Helper `Category::keywordList()`, normalisasi & audit kata kunci pada `CategoryService`, validasi pada `CategoryController`, serta kata kunci bawaan untuk 6 kategori pengeluaran standar di `DatabaseSeeder` (tidak menimpa kata kunci kustom).
  - UI `pages/settings/Categories.vue` dilengkapi kolom `Kata Kunci OCR` dan input kata kunci dipisah koma.
- **Ekstraksi Item Rinci, Pajak & Diskon (`FR-OCR-12`)**:
  - `OcrResult` diperluas dengan `subtotal`, `discount`, `tax` (kompatibel mundur).
  - `OcrNormalizer`: menambah `normalizeNonNegativeRupiah()` (mendukung `0` dan diskon bertanda minus) dan `normalizeItems()` (maks 50 item, hitung subtotal otomatis, turunkan subtotal kuitansi) tanpa mengubah perilaku ketat `normalizeRupiah()`.
  - `GeminiOcrProvider` diperluas prompt dan `responseSchema`-nya untuk `items`, `subtotal`, `discount`, `tax`.
  - `FakeOcrProvider` diperkaya dengan item & diskon pada struk default, item pada nota tulis tangan, serta fixture `pajak`/`tax` (`CV Nusantara Elektronik`).
- **Layanan Saran Kategori & Integrasi Controller (`FR-OCR-13`, `FR-OCR-12`)**:
  - `CategorySuggestionService` (server) dan `resources/js/utils/categorySuggester.ts` (klien) menggunakan bobot deterministik (vendor `3`, item `2`, uraian `2`, teks mentah `1`) dengan batas kata Unicode untuk kata pendek (`<= 3` huruf).
  - `OcrScanController::show()` mengirim `categorySuggestions` & `categories.*.keywords`; `TransactionController::show()` mengirim `ocrBreakdown` untuk transaksi hasil OCR.
- **Antarmuka Vue 3 + TS (`@/components/ui/kit`)**:
  - `OcrVerificationForm.vue` menampilkan strip saran kategori (pre-select teratas, kata kunci cocok, tombol pilih/alternatif), tabel item/subtotal/diskon/pajak + lencana selisih, serta tombol **Isi Keterangan dari Item** (semua perubahan tetap mereset centang `FR-OCR-08`).
  - `pages/scans/Show.vue` menyertakan `categorySuggestions` pada `usePoll`; `pages/transactions/Show.vue` menampilkan kartu baca-saja rincian item kuitansi.
- **Pengujian Otomatis**: `tests/Feature/Ocr/OcrItemsAndCategorySuggestionTest.php`, `resources/js/utils/__tests__/categorySuggester.test.ts`, dan perluasan `resources/js/components/scans/__tests__/OcrVerificationForm.test.ts`.
- **Dokumentasi**: pembaruan `docs/README.md`, `docs/database.md`, `docs/ocr.md`, `docs/traceability.md`, dan `docs/testing.md`.

## [0.5.0-f2m1] — 2026-12-26 (Fase 2 — F2-M1: Transfer Antar Akun & Filter Lanjutan Buku Kas)

> Catatan: Milestone M5 (deploy shared hosting, runbook, panduan pengguna) ditunda sementara sesuai keputusan pemilik proyek.

### Ditambahkan
- **Skema, Enum & Model Transfer (`FR-TRX-08`)**:
  - Migrasi `2026_12_26_000001_add_transfer_fields_to_transactions_table` menambahkan `transfer_group_id` (`char(36)`, berindeks) dan `transfer_pair_id` (self-FK `nullOnDelete`).
  - `TransactionSource::Transfer`, helper `Transaction::isTransfer()`, relasi `transferPair()`, serta kategori bawaan `Transfer Keluar` & `Transfer Masuk` di `DatabaseSeeder`.
- **Layanan Bisnis & Aturan A2**:
  - `TransferService`: `checkWarnings()` (`BR-06`) dan `create()` atomik dengan `DB::transaction()` + `lockForUpdate()` berurutan ID (`NFR-08`), validasi `BR-01`, `BR-04`, `BR-06`, `BR-08` terhadap kedua akun, `BR-10`, lampiran opsional, dan audit log `transaction.transfer_created` untuk kedua sisi.
  - `TransactionService`: menolak edit satu sisi transaksi transfer dan membatalkan kedua sisi secara atomik saat `void()` (termasuk cek `BR-06` untuk sisi `in` pada akun Kas Tunai).
  - `LedgerService` & `ReportService`: menerapkan aturan A2 (transfer **netral** pada total Masuk/Keluar, grafik, dan rekap gabungan agar arus kas tidak terinflasi, namun **tetap dihitung** pada saldo per akun dan tampilan akun tunggal).
- **Pencarian & Filter Lanjutan Buku Kas (`FR-LED-07`)**:
  - `LedgerService::getLedger()` mendukung `q` (uraian, penerima/penyetor, no. bukti, `#ID`), `category_id`, `fund_source_id`, `status`, `min_amount`, `max_amount`, dan `transfer` (`only`/`exclude`) yang disaring **setelah** saldo berjalan dihitung.
- **Controller, Request & Rute**: `TransferController`, `StoreTransferRequest`, rute `/transfers/create`, `/transfers/check-warnings`, `/transfers`, pembaruan `TransactionController` dan `LedgerController`.
- **Antarmuka Vue 3 + TS (`@/components/ui/kit`, tanpa `<select>`/`date` bawaan)**:
  - Halaman baru `pages/transactions/Transfer.vue`.
  - Pembaruan `pages/ledger/Index.vue` (tombol Transfer, bar pencarian, panel Filter Lanjutan, chip `<Tag removable>`, badge transfer, info filter aktif), `pages/transactions/Show.vue` (tautan pasangan, sembunyikan edit, peringatan void dua sisi), `pages/Dashboard.vue`, dan `pages/transactions/Create.vue`.
- **Pengujian Otomatis**: `tests/Feature/Transactions/TransferTest.php` dan `tests/Feature/Ledger/AdvancedFilterTest.php`.
- **Dokumentasi**: pembaruan `docs/README.md`, `docs/database.md`, `docs/architecture.md`, `docs/traceability.md`, dan `docs/testing.md`.

## [0.4.0-m4] — 2026-12-26 (Milestone 4: Pindai Kuitansi OCR, Verifikasi Multi-Foto, & Evaluasi Akurasi)

### Ditambahkan
- **Enum, Model & Keamanan Lampiran**:
  - `OcrScanStatus` (PHP 8.3 Backed Enum: `uploaded`, `queued`, `processing`, `needs_review`, `confirmed`, `discarded`, `failed`) dan cast/helper pada `OcrScan`.
  - Pengetatan `AttachmentPolicy::view()`: foto draf OCR yang belum dikonfirmasi (`transaction_id = null`) hanya dapat diakses oleh `bendahara` (`BR-09`, Lampiran A).
  - `AttachmentService::validateImageFile()`, `storeForOcrScan()` (sanitasi EXIF via GD ke `private_proofs/ocr/YYYY/MM/`), dan `deleteUnlinkedScanAttachments()`.
- **Lapisan Layanan OCR (`app/Services/Ocr/`)**:
  - Kontrak `OcrProvider`, DTO `OcrResult`, `OcrProviderException`, `OcrNormalizer` (normalisasi Rupiah, tanggal Indonesia, ambang keyakinan `0.75`, validasi kata kunci `FR-OCR-06` kecuali tulis tangan, sinkronisasi `receipt_type` ↔ `is_handwritten`, `suggest_manual`).
  - Tiga implementasi provider: `GeminiOcrProvider` (1 panggilan REST multimodal untuk 1–5 foto dengan `responseSchema`, model dari config, timeout maks 25 dtk, API key via header `x-goog-api-key`, tanpa identitas pengguna), `ManualOcrProvider` (`FR-OCR-15`), dan `FakeOcrProvider`.
  - `OcrProviderManager` yang selalu memilih `ManualOcrProvider` saat `app_settings.ocr_enabled = false`.
- **Job, Orkestrasi & Integrasi Transaksi**:
  - `ProcessOcrScanJob` (mendukung mode `queue` via database & `sync`, `$tries = 1`, logging terstruktur `NFR-13`, fallback `failed` ramah pengguna `FR-OCR-10`).
  - `TransactionService::createFromOcrScan()` dan dukungan `$existingHashes` pada `checkWarnings()` untuk deteksi duplikat SHA-256 foto draf OCR (`FR-TRX-07`).
  - `OcrScanService`: orkestrasi unggah multi-foto, konfirmasi atomik (`DB::transaction()` + `lockForUpdate()`), pencatatan 3 baris `ocr_corrections` (`date`, `total`, `vendor` — kecuali mode manual), dan pembuangan draf fisik.
- **Perintah Artisan & Penjadwalan**:
  - `ocr:prune-drafts` (`--days`, `--dry-run`) terjadwal harian pukul `02:00 WIB` di `routes/console.php` (`FR-OCR-14`).
  - `ocr:evaluate` (`--from`, `--to`, `--receipt-type`, `--csv`) menghitung exact match `total`, `date`, kemiripan nama toko, `avg`/`p95` waktu proses per `receipt_type`, memisahkan `ringkasan_cetak` (ambang PRD ≥ 85%) dari `tulis_tangan`, serta mengekspor CSV (`FR-OCR-17`).
- **Controller, FormRequest & Route**: `OcrScanController`, `StoreOcrScanRequest`, `ConfirmOcrScanRequest` (`verified_checkbox` wajib `accepted`), serta rute `/scans/create`, `/scans`, `/scans/{ocrScan}`, `/scans/{ocrScan}/check-warnings`, `/scans/{ocrScan}/confirm`, dan `DELETE /scans/{ocrScan}`.
- **Antarmuka Vue 3 + TS (UI-Kit & Dual-Icon)**:
  - `resources/js/utils/imageCompressor.ts` (kompresi klien 1600 px, JPEG `0.82`, `FR-OCR-02`).
  - `ReceiptPhotoViewer.vue` (multi-foto, zoom `75%–250%`, rotasi 90°, strip thumbnail) dan `OcrVerificationForm.vue` (banner kontekstual, sorotan keyakinan rendah, reset centang wajib `FR-OCR-08`, modal peringatan duplikat/kas negatif, dialog buang draf).
  - `pages/scans/Create.vue` (kamera `capture="environment"` + galeri bertahap + daftar draf) dan `pages/scans/Show.vue` (auto-polling `usePoll`, `ResizableSplitPane` desktop, bertumpuk mobile).
  - Tautan aktif **Pindai Kuitansi** (`G` lalu `P`) di `AppLayout.vue` serta tombol cepat di `Dashboard.vue` dan `transactions/Create.vue`.
- **Pengujian Otomatis**: `OcrNormalizerAndProvidersTest.php`, `OcrScanWorkflowTest.php`, `OcrCommandsTest.php`, `imageCompressor.test.ts`, dan `OcrVerificationForm.test.ts`.
- **Dokumentasi**: penambahan `docs/ocr.md` dan pembaruan `docs/README.md`, `docs/architecture.md`, `docs/business-rules.md`, `docs/traceability.md`, `docs/testing.md`.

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
