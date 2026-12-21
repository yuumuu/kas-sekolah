# Matriks Keterlacakan (Traceability Matrix) — Buku Kas Sekolah

Pemetaan kebutuhan fungsional (`FR-*`) dan non-fungsional (`NFR-*`) dari [SRS.md v0.3](artifacts/SRS.md) ke implementasi kode, pengujian otomatis, dan status per **Fase 2 — F2-M2** (M5 ditunda sementara).

## Kebutuhan Fungsional

| ID | Kebutuhan | Implementasi Kode | Pengujian | Status |
| --- | --- | --- | --- | --- |
| FR-AUTH-01 | Login email & kata sandi ter-hash | `LoginRequest.php`, `AuthenticatedSessionController.php` | `AuthenticationSecurityTest.php` | Selesai (M1) |
| FR-AUTH-02 | Rate limiting login (5/menit) | `LoginRequest.php` | `AuthenticationSecurityTest.php` | Selesai (M1) |
| FR-AUTH-03 | Lupa & reset kata sandi lewat email | `PasswordResetLinkController.php`, `NewPasswordController.php` | `AuthenticationSecurityTest.php`, `PasswordResetTest.php` | Selesai (M1) |
| FR-AUTH-04 | Kelola bendahara cadangan & pembaca (blokir diri sendiri & terakhir) | `UserManagementService.php`, `UserController.php`, `settings/Users.vue` | `UserManagementTest.php` | Selesai (M1) |
| FR-AUTH-05 | Otorisasi peran lewat Policy | `app/Policies/*` | `RoleAuthorizationTest.php`, `TransactionManagementTest.php`, `AttachmentSecurityTest.php` | Selesai (M1/M2) |
| FR-AUTH-06 | Autentikasi dua faktor opsional (C) | — | — | Di luar MVP |
| FR-AUTH-07 | Registrasi publik dimatikan | `routes/auth.php` | `AuthenticationSecurityTest.php` | Selesai (M1) |
| FR-AUTH-08 | Akun nonaktif ditolak di setiap request | `EnsureUserIsActive.php` | `AuthenticationSecurityTest.php`, `AttachmentSecurityTest.php` | Selesai (M1/M2) |
| FR-MST-01 | CRUD akun & kunci saldo awal (`BR-12`) | `AccountService.php`, `AccountController.php`, `settings/Accounts.vue` | `MasterDataTest.php` | Selesai (M1) |
| FR-MST-02 | CRUD kategori (`BR-07`) | `CategoryService.php`, `CategoryController.php`, `settings/Categories.vue` | `MasterDataTest.php` | Selesai (M1) |
| FR-MST-03 | Profil sekolah & sanitasi logo | `SchoolProfileService.php`, `SchoolProfileController.php`, `settings/Profile.vue` | `MasterDataTest.php` | Selesai (M1) |
| FR-MST-04 | Pengaturan umum (ambang bukti, kas negatif, OCR, retensi) | `AppSettingService.php`, `AppSettingController.php`, `settings/General.vue` | `MasterDataTest.php` | Selesai (M1) |
| FR-MST-05 | CRUD sumber dana (`BR-07`) | `FundSourceService.php`, `FundSourceController.php`, `settings/FundSources.vue` | `MasterDataTest.php` | Selesai (M1) |
| FR-MST-06 | CRUD template laporan, duplikasi, set default | `ReportTemplateService.php`, `ReportTemplateController.php`, `settings/ReportTemplates.vue` | `ReportTemplateManagementTest.php` | Selesai (M3) |
| FR-TRX-01 | Tambah transaksi masuk/keluar dengan sumber dana wajib | `TransactionService::create()`, `TransactionController.php`, `TransactionForm.vue` | `TransactionManagementTest.php` | Selesai (M2) |
| FR-TRX-02 | Kolom penerima/toko & nomor referensi opsional | `TransactionService.php`, `TransactionForm.vue` | `TransactionManagementTest.php` | Selesai (M2) |
| FR-TRX-03 | Ubah transaksi di periode terbuka + audit log | `TransactionService::update()`, `transactions/Edit.vue` | `TransactionManagementTest.php` | Selesai (M2) |
| FR-TRX-04 | Void transaksi dengan alasan wajib (tanpa hapus) | `TransactionService::void()`, `transactions/Show.vue` | `TransactionManagementTest.php` | Selesai (M2) |
| FR-TRX-05 | Lampiran bukti gambar/PDF (banyak per transaksi) | `AttachmentService.php`, `AttachmentController.php` | `AttachmentSecurityTest.php` | Selesai (M2) |
| FR-TRX-06 | Bukti wajib untuk pengeluaran ≥ ambang (`BR-13`) | `TransactionService.php`, `AttachmentService::delete()`, `transactionRules.ts` | `TransactionManagementTest.php`, `AttachmentSecurityTest.php`, `transactionRules.test.ts` | Selesai (M2) |
| FR-TRX-07 | Peringatan duplikat non-blocking (hash & kombinasi) | `TransactionService::checkWarnings()`, `TransactionForm.vue` | `TransactionManagementTest.php` | Selesai (M2) |
| FR-TRX-08 | Transfer antar akun (berpasangan, netral di total gabungan, void kedua sisi) | `TransferService.php`, `TransferController.php`, `StoreTransferRequest.php`, `TransactionService.php`, `LedgerService.php`, `ReportService.php`, `transactions/Transfer.vue` | `TransferTest.php` | **Selesai (F2-M1)** |
| FR-TRX-09 | Peringatan/blokir saldo Kas Tunai negatif (`BR-06`) | `LedgerService::evaluateCashNegativeRisk()`, `TransactionService.php`, `TransactionForm.vue` | `TransactionManagementTest.php` | Selesai (M2) |
| FR-LED-01 | Saldo awal periode dari akun + transaksi aktif sebelumnya | `LedgerService::getOpeningBalanceForPeriod()` | `LedgerServiceTest.php` | Selesai (M2) |
| FR-LED-02 | Saldo berjalan urut `(trx_date, id)` | `LedgerService::getLedger()` | `LedgerServiceTest.php` | Selesai (M2) |
| FR-LED-03 | Dashboard KPI & grafik arus kas | `LedgerService::getDashboardSummary()`, `DashboardController.php`, `Dashboard.vue` | `LedgerServiceTest.php` | Selesai (M2) |
| FR-LED-04 | Filter periode & akun | `PeriodAccountFilterBar.vue`, `DashboardController.php`, `LedgerController.php` | `LedgerServiceTest.php` | Selesai (M2) |
| FR-LED-05 | Kas Masuk & Kas Keluar dengan saldo berjalan benar | `LedgerController.php`, `LedgerService::getLedger()`, `ledger/Index.vue` | `LedgerServiceTest.php` | Selesai (M2) |
| FR-LED-06 | Detail transaksi, bukti, pelaku, riwayat perubahan | `TransactionController::show()`, `transactions/Show.vue` | `TransactionManagementTest.php` | Selesai (M2) |
| FR-LED-07 | Pencarian & filter lanjutan buku kas (kata kunci, kategori, sumber dana, status, nominal, transfer) | `LedgerService::getLedger()`, `LedgerController.php`, `ledger/Index.vue` | `AdvancedFilterTest.php` | **Selesai (F2-M1)** |
| FR-OCR-01 | Unggah 1–5 foto JPG/PNG/WebP (kamera/galeri, maks. 10 MB) | `StoreOcrScanRequest.php`, `AttachmentService::storeForOcrScan()`, `scans/Create.vue` | `OcrScanWorkflowTest.php` | Selesai (M4) |
| FR-OCR-02 | Kompresi gambar di klien (1600 px, JPEG 0,82) | `resources/js/utils/imageCompressor.ts`, `scans/Create.vue` | `imageCompressor.test.ts` | Selesai (M4) |
| FR-OCR-03 | Proses asinkron `queue` atau langsung `sync` + polling UI | `ProcessOcrScanJob.php`, `OcrScanService.php`, `scans/Show.vue` (`usePoll`) | `OcrScanWorkflowTest.php` | Selesai (M4) |
| FR-OCR-04 | Ekstraksi & normalisasi tanggal, total, nama toko | `OcrNormalizer.php`, `GeminiOcrProvider.php`, `FakeOcrProvider.php` | `OcrNormalizerAndProvidersTest.php` | Selesai (M4) |
| FR-OCR-05 | Nilai keyakinan per field & sorotan di bawah ambang 0,75 | `OcrNormalizer.php`, `OcrVerificationForm.vue` | `OcrNormalizerAndProvidersTest.php`, `OcrVerificationForm.test.ts` | Selesai (M4) |
| FR-OCR-06 | Validasi kata kunci kuitansi (dilewati untuk tulis tangan) | `OcrNormalizer::hasReceiptKeywords()`, `OcrVerificationForm.vue` | `OcrNormalizerAndProvidersTest.php` | Selesai (M4) |
| FR-OCR-07 | Layar verifikasi side-by-side desktop & stacked mobile + zoom/rotasi | `ReceiptPhotoViewer.vue`, `scans/Show.vue` (`ResizableSplitPane`) | Verifikasi manual M4 | Selesai (M4) |
| FR-OCR-08 | Reset centang konfirmasi saat field berubah; blokir simpan | `OcrVerificationForm.vue`, `ConfirmOcrScanRequest.php` | `OcrVerificationForm.test.ts`, `OcrScanWorkflowTest.php` | Selesai (M4) |
| FR-OCR-09 | Konfirmasi atomik (transaksi + lampiran + koreksi + audit log) | `OcrScanService::confirm()`, `TransactionService::createFromOcrScan()` | `OcrScanWorkflowTest.php` | Selesai (M4) |
| FR-OCR-10 | Fallback manual saat OCR gagal/timeout dengan foto tetap tampil | `ProcessOcrScanJob.php`, `OcrVerificationForm.vue` | `OcrScanWorkflowTest.php`, `OcrVerificationForm.test.ts` | Selesai (M4) |
| FR-OCR-11 | Simpan koreksi OCR vs nilai final (`ocr_corrections`) | `OcrScanService::confirm()`, model `OcrCorrection` | `OcrScanWorkflowTest.php` | Selesai (M4) |
| FR-OCR-12 | Ekstraksi item rinci, pajak, dan diskon | `OcrResult.php`, `OcrNormalizer.php`, `GeminiOcrProvider.php`, `FakeOcrProvider.php`, `TransactionController.php`, `OcrVerificationForm.vue`, `transactions/Show.vue` | `OcrItemsAndCategorySuggestionTest.php`, `OcrVerificationForm.test.ts` | **Selesai (F2-M2)** |
| FR-OCR-13 | Saran kategori berbasis kata kunci | `Category.php`, `CategoryService.php`, `CategoryController.php`, `CategorySuggestionService.php`, `categorySuggester.ts`, `settings/Categories.vue`, `OcrScanController.php`, `OcrVerificationForm.vue` | `OcrItemsAndCategorySuggestionTest.php`, `categorySuggester.test.ts`, `OcrVerificationForm.test.ts` | **Selesai (F2-M2)** |
| FR-OCR-14 | Pembersihan harian draf kedaluwarsa & berkas fisik | `PruneOcrDraftsCommand.php`, `routes/console.php` | `OcrCommandsTest.php` | Selesai (M4) |
| FR-OCR-15 | Mode tanpa OCR (`ocr_enabled = false`) manual penuh | `OcrProviderManager.php`, `ManualOcrProvider.php`, `OcrScanService.php` | `OcrScanWorkflowTest.php` | Selesai (M4) |
| FR-OCR-16 | Penanda `is_handwritten` / `receipt_type` & saran isi manual | `OcrNormalizer.php`, `OcrScanService.php`, `OcrVerificationForm.vue` | `OcrNormalizerAndProvidersTest.php`, `OcrScanWorkflowTest.php` | Selesai (M4) |
| FR-OCR-17 | Perintah `ocr:evaluate` (ringkasan terminal & CSV per jenis) | `EvaluateOcrAccuracyCommand.php` | `OcrCommandsTest.php` | Selesai (M4) |
| FR-RPT-01 | Laporan bulanan: kop, periode, saldo awal, rincian, total, saldo akhir | `ReportService.php`, `ReportController.php`, `reports/Monthly.vue` | `MonthlyReportTest.php` | Selesai (M3) |
| FR-RPT-02 | Rekap per kategori, akun, dan sumber dana (`BR-10`) | `ReportService.php`, `reports/Monthly.vue`, `monthly-pdf.blade.php`, `ReportSummarySheet.php` | `MonthlyReportTest.php` | Selesai (M3) |
| FR-RPT-03 | Blok tanda tangan bendahara & kepala sekolah | `ReportService.php`, `reports/Monthly.vue`, `monthly-pdf.blade.php`, `ReportSummarySheet.php` | `MonthlyReportTest.php` | Selesai (M3) |
| FR-RPT-04 | Cetak lewat browser dengan gaya cetak *forced-light* | `resources/css/app.css` (`@media print`), `reports/Monthly.vue` | Verifikasi manual M3 | Selesai (M3) |
| FR-RPT-05 | Ekspor PDF (DomPDF) & Excel (Laravel Excel 4.x) identik | `ReportController::export()`, `monthly-pdf.blade.php`, `app/Exports/*` | `MonthlyReportTest.php` | Selesai (M3) |
| FR-RPT-06 | Daftar lampiran / nomor bukti pada laporan | `ReportService::buildAttachmentList()`, `ReportAttachmentsSheet.php` | `MonthlyReportTest.php` | Selesai (M3) |
| FR-RPT-07 | Multi-template laporan (`FR-MST-06`, `BR-11`) | `ReportTemplateService.php`, `ReportService.php`, `reports/Monthly.vue` | `MonthlyReportTest.php` | Selesai (M3) |
| FR-AUD-01 | Tutup periode oleh bendahara (`BR-04`) | `AccountingPeriodService::close()`, `AccountingPeriodController.php`, `settings/Periods.vue` | `AccountingPeriodTest.php` | Selesai (M3) |
| FR-AUD-02 | Buka kembali periode dengan alasan wajib | `AccountingPeriodService::reopen()`, `settings/Periods.vue` | `AccountingPeriodTest.php` | Selesai (M3) |
| FR-AUD-03 | Audit log append-only | `AuditService.php`, tabel `audit_logs` | `TransactionManagementTest.php`, `AuditLogPageTest.php` | Selesai (M1–M3) |
| FR-AUD-04 | Halaman riwayat audit terfilter (ikut MVP) | `AuditLogController.php`, `audit/Index.vue` | `AuditLogPageTest.php` | Selesai (M3) |

## Kebutuhan Non-Fungsional

| ID | Kategori | Implementasi / Catatan | Status |
| --- | --- | --- | --- |
| NFR-01 | Kinerja buku kas | Indeks komposit `(trx_date, id)`, `(account_id, trx_date, id)`, agregasi tanpa N+1 di `LedgerService` | Aktif (M2) |
| NFR-02 | Kinerja OCR | `gemini.timeout` ≤ 25 dtk, mode `queue` / `sync` via config, pencatatan `processing_ms` & p95 di `ocr:evaluate` | Aktif (M4) |
| NFR-03 | Keamanan web | `SecurityHeadersMiddleware`, CSRF, Eloquent parameterized, registrasi publik mati | Aktif (M1/M2) |
| NFR-04 | Keamanan berkas | `finfo` MIME asli, magic bytes `%PDF-`, nama acak UUID, hapus EXIF via GD, `nosniff`, disk privat | Aktif (M2) |
| NFR-05 | Privasi OCR | `ocr_enabled` default `false` di produksi; hanya gambar tanpa EXIF & identitas; API key di header `x-goog-api-key` | Aktif (M4) |
| NFR-06 | Backup & pemulihan | Prosedur backup harian & uji pemulihan | Terencana (M5) |
| NFR-07 | Ketersediaan | Mengikuti SLA hosting | Terencana (M5) |
| NFR-08 | Integritas & konkurensi | `DB::transaction()` + `lockForUpdate()` berurutan per ID akun di `TransactionService` & `AccountService` | Aktif (M1/M2) |
| NFR-09 | Kegunaan (SUS ≥ 68) | Desain presisi Attio, bahasa ramah non-teknis, empty state jelas | Aktif (uji pilot M5) |
| NFR-10 | Aksesibilitas WCAG 2.1 AA | Label form, `focus-visible`, `aria-live`, `prefers-reduced-motion` | Aktif (M1/M2) |
| NFR-11 | Kompatibilitas browser | Chrome, Edge, Safari, Firefox modern + Android/iOS | Aktif (verifikasi M5) |
| NFR-12 | Pemeliharaan | Laravel Pint (PSR-12), Pest + Vitest, `config.platform.php = 8.3.0`, migrasi portabel MariaDB | Aktif (M1/M2) |
| NFR-13 | Observabilitas | Log terstruktur transaksi, `ocr.scan.processed`, `ocr.scan.failed`, dan `ocr.drafts.pruned` | Aktif (M4) |
| NFR-14 | Lokalisasi | Bahasa Indonesia, `Asia/Jakarta` (WIB), Rupiah bulat (`format.ts`) | Aktif (M1/M2) |
