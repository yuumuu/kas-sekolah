# ADR-004: Ekspor Laporan Bulanan dengan DomPDF & Laravel Excel 4.x

- **Status**: Diterima
- **Tanggal**: 25 Desember 2026
- **Terkait**: [SRS.md](../artifacts/SRS.md) (`FR-RPT-04`, `FR-RPT-05`, `NFR-12`, T1)

## Konteks
Sekolah membutuhkan ekspor laporan bulanan dalam format **Cetak browser**, **PDF**, dan **Excel** dengan angka yang identik dengan tampilan layar. Lingkungan *shared hosting* biasanya tidak mengizinkan pemasangan binary eksternal seperti Chromium/Puppeteer atau `wkhtmltopdf`.

## Keputusan
1. **PDF**: menggunakan `barryvdh/laravel-dompdf` (`^3.1`) yang **murni PHP** tanpa binary headless browser.
2. **Excel**: menggunakan `maatwebsite/excel` (`^4.0`, kompatibel Laravel 12 & PHP `^8.3`).
3. Seluruh angka pada Web, PDF, dan Excel wajib berasal dari layanan yang sama (`LedgerService` → `ReportService`).

## Konsekuensi
- Pembuatan PDF dan Excel dapat berjalan di *shared hosting* biasa dengan ekstensi standar (`gd`, `zip`, `xml`, `mbstring`).
- **Perhatian versi PHP hosting**: `maatwebsite/excel` 4.x mensyaratkan **PHP ≥ 8.3** (versi PHP hosting wajib diverifikasi sebelum Milestone 3). Apabila hosting hanya mendukung PHP 8.2, hosting harus dinaikkan ke 8.3 atau pustaka Excel diganti.
