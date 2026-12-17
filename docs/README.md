# Dokumentasi Proyek — Buku Kas Sekolah

Indeks seluruh dokumentasi teknis, desain, keputusan arsitektur, dan spesifikasi produk untuk aplikasi **Buku Kas Sekolah dengan Pemindaian Kuitansi OCR**.

## Sumber Kebenaran Kebutuhan
- [PRD.md](artifacts/PRD.md) — *Product Requirements Document* (v0.3): tujuan, persona, ruang lingkup MVP vs Fase 2/3, metrik keberhasilan, risiko, dan pertanyaan terbuka.
- [SRS.md](artifacts/SRS.md) — *Software Requirements Specification* (v0.3): arsitektur, kebutuhan fungsional (`FR-*`), aturan bisnis (`BR-*`), model data, `NFR-*`, dan milestone M1–M5.

## Desain & Referensi Visual
- [design.md](design.md) — Sistem desain presisi **Attio** (token warna Light/Dark + *forced-light* `@media print`, Header 3-Tingkat, data grid, kerapatan *hybrid*, dan ikonografi dinamis `@icons-d2/vue` default **Sticker**).
- [design-mockup.html](design-mockup.html) — Mockup visual interaktif mandiri (buka langsung di browser).
- [style.md](style.md) — Catatan referensi gaya dari pemilik proyek.

## Arsitektur, Aturan Bisnis, Pengujian & Basis Data (Diperbarui Setiap Milestone)
- [architecture.md](architecture.md) — Gambaran arsitektur monolit Laravel 13 + Vue 3 TS Inertia (+ Laravel Boost dev-only), lapisan layanan aktif (M1–M2), dan diagram urutan alur OCR (`queue` & `sync`).
- [database.md](database.md) — ERD Mermaid 13 tabel domain, kamus data, indeks, aturan integritas (`BR-01`, `BR-07`, `BR-10`, `BR-12`), dan catatan kompatibilitas MySQL 8 / MariaDB.
- [business-rules.md](business-rules.md) — Pemetaan tiap `BR-01` s.d. `BR-14` ke file kode dan uji otomatis.
- [traceability.md](traceability.md) — Matriks `FR-*` / `NFR-*` ke kode, uji, dan status.
- [ocr.md](ocr.md) — Penyedia OCR, prompt & skema JSON ketat, ambang keyakinan, `ocr:prune-drafts`, `ocr:evaluate`, dan prosedur golden set.
- [testing.md](testing.md) — Strategi pengujian Pest & Vitest, `DemoSeeder`, dan skenario uji manual desktop & mobile (`390px`).

## Dokumen yang Menyusul pada Milestone Berikutnya
- `docs/deployment.md` *(M5)* — Persyaratan hosting, struktur folder luar `public_html`, cron, migrasi tanpa SSH, rollback.
- `docs/runbook.md` *(M5)* — Backup/pemulihan, tutup periode, penanganan OCR gagal, pergantian bendahara.
- `docs/user-guide.md` *(M5)* — Panduan bendahara dan pembaca Bahasa Indonesia dengan tangkapan layar.

## Catatan Keputusan Arsitektur (ADR)
1. [ADR-001: Arsitektur Single-Tenant Satu Sekolah](adr/001-single-tenant-satu-sekolah.md)
2. [ADR-002: Nominal Rupiah Bulat sebagai BIGINT](adr/002-nominal-bigint-rupiah-bulat.md)
3. [ADR-003: Antrean Database & Mode Eksekusi OCR Ganda (Queue/Sync)](adr/003-antrean-database-dan-mode-sinkron-ocr.md)
4. [ADR-004: Ekspor Laporan dengan DomPDF & Laravel Excel 4.x](adr/004-dompdf-dan-laravel-excel.md)
5. [ADR-005: Gemini API di Balik `OcrProvider` & Sakelar Manual](adr/005-gemini-ocr-provider-dan-sakelar-manual.md)
6. [ADR-006: Sistem Desain Gaya Attio & Paket Ikon Dinamis (Default Sticker)](adr/006-design-system-dan-ikonografi.md)

## Riwayat Perubahan
- [CHANGELOG.md](../CHANGELOG.md)
