# Aturan Bisnis (BR-01 s.d. BR-14) — Buku Kas Sekolah

Pemetaan seluruh aturan bisnis dari [SRS.md Bagian 5](artifacts/SRS.md) ke file kode dan pengujian otomatis yang menegakkannya.

Status: **Milestone 2** (diperbarui setiap milestone).

| ID | Ringkasan Aturan | Lokasi Penegakan (Kode) | Pengujian Otomatis | Status |
| --- | --- | --- | --- | --- |
| **BR-01** | Nominal bilangan bulat Rupiah > 0, disimpan `BIGINT` (tanpa floating point) | `database/migrations/2026_12_25_000002_create_ledger_ocr_audit_tables.php`, `StoreTransactionRequest.php`, `UpdateTransactionRequest.php`, `TransactionService::assertAmountPositive()` | `TransactionManagementTest.php` (`FR-TRX-01, FR-TRX-02, BR-01 & BR-10`) | Aktif (M2) |
| **BR-02** | Pengeluaran menurunkan saldo, penerimaan menaikkan; transaksi `void` tidak dihitung | `app/Services/LedgerService.php` (`getOpeningBalanceForPeriod`, `getLedger`, `getAccountBalancesForPeriod`) | `LedgerServiceTest.php` (`FR-LED-01 & BR-02`) | Aktif (M2) |
| **BR-03** | Draf scan OCR tidak memengaruhi saldo sampai dikonfirmasi | `app/Services/LedgerService.php` (hanya membaca tabel `transactions` berstatus `posted`) | `LedgerServiceTest.php` (`FR-LED-02 & BR-03`) | Aktif (M2/M4) |
| **BR-04** | Transaksi pada periode tertutup tidak dapat ditambah, diubah, atau di-void (periode lama & baru harus terbuka) | `TransactionService::assertPeriodOpen()`, `AttachmentService::delete()`, `LedgerService::isPeriodClosed()` | `TransactionManagementTest.php` (`FR-TRX-03 & BR-04`) | Aktif (M2; UI tutup/buka di M3) |
| **BR-05** | Tidak ada penghapusan permanen transaksi; hanya `void` dengan alasan wajib | `routes/web.php` (tanpa rute `DELETE /transactions/{id}`), `TransactionService::void()`, `AttachmentService::delete()` | `TransactionManagementTest.php` (`FR-TRX-04 & BR-05`) | Aktif (M2) |
| **BR-06** | Saldo Kas Tunai negatif: peringatan + konfirmasi (default `warn`), atau blokir (`block`) | `LedgerService::evaluateCashNegativeRisk()`, `TransactionService::assertCashNegativePolicy()`, `TransactionForm.vue` | `TransactionManagementTest.php` (`FR-TRX-09 & BR-06`) | Aktif (M2) |
| **BR-07** | Kategori dan sumber dana yang sudah terpakai tidak boleh dihapus, hanya dinonaktifkan | `app/Services/CategoryService.php`, `app/Services/FundSourceService.php` | `MasterDataTest.php` (`FR-MST-02, FR-MST-05 & BR-07`) | Aktif (M1) |
| **BR-08** | Tanggal transaksi tidak boleh di masa depan (kecuali diizinkan pengaturan) dan tidak boleh sebelum `opening_date` akun | `TransactionService::assertTransactionDateAllowed()` | `TransactionManagementTest.php` (`BR-08 & FR-LED-06`) | Aktif (M2) |
| **BR-09** | Berkas bukti hanya dapat diakses pengguna aktif terautentikasi yang berhak | `config/filesystems.php` (`private_proofs`), `AttachmentPolicy.php`, `AttachmentController.php`, `EnsureUserIsActive.php` | `AttachmentSecurityTest.php` (`BR-09`) | Aktif (M2) |
| **BR-10** | Sumber dana wajib di setiap transaksi; rekap per sumber dana hanya arus masuk & keluar (tanpa saldo berjalan terpisah) | Migrasi `fund_source_id NOT NULL`, `StoreTransactionRequest.php`, `UpdateTransactionRequest.php` (rekap di `ReportService` M3) | `TransactionManagementTest.php` (`BR-10`) | Aktif (M2; rekap di M3) |
| **BR-11** | Template laporan hanya mengatur tampilan dan susunan; angka selalu dari data transaksi | Ditegakkan di `ReportService` (M3) | Menyusul di M3 | Terencana (M3) |
| **BR-12** | Saldo awal & tanggal saldo awal akun dikunci setelah ada transaksi apa pun pada akun itu (termasuk `void`) | `app/Models/Account.php` (`isOpeningLocked()`), `app/Services/AccountService.php` | `MasterDataTest.php` (`FR-MST-01 & BR-12`) | Aktif (M1) |
| **BR-13** | Bukti wajib untuk pengeluaran ≥ ambang pengaturan (bawaan Rp100.000; 0 menonaktifkan) | `TransactionService::create()`, `TransactionService::update()`, `AttachmentService::delete()`, `resources/js/utils/transactionRules.ts` | `TransactionManagementTest.php`, `AttachmentSecurityTest.php`, `transactionRules.test.ts` | Aktif (M2) |
| **BR-14** | Penerimaan SPP dicatat agregat per hari sebagai kas masuk biasa | Panduan kontekstual di `TransactionForm.vue` (`isSppRelated`) & data contoh `DemoSeeder.php` | `transactionRules.test.ts` | Aktif (M2) |
