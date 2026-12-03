# ADR-002: Nominal Rupiah Bulat Disimpan sebagai BIGINT

- **Status**: Diterima
- **Tanggal**: 25 Desember 2026
- **Terkait**: [SRS.md](../artifacts/SRS.md) (`BR-01`, `NFR-14`)

## Konteks
Penggunaan tipe `FLOAT` atau `DOUBLE` untuk nilai uang rawan menghasilkan selisih pembulatan (*floating-point rounding error*). Di sisi lain, transaksi kas sekolah di Indonesia dicatat dalam **Rupiah bulat tanpa desimal** (sen).

## Keputusan
1. Seluruh kolom nominal di database (`transactions.amount`, `app_settings.receipt_required_threshold`) disimpan sebagai **`UNSIGNED BIGINT`**, sedangkan saldo awal akun (`accounts.opening_balance`) disimpan sebagai **`BIGINT`** bertanda.
2. Di kode PHP dan TypeScript, nominal diolah sebagai bilangan bulat (`int` / `number` integer) dan diformat hanya saat ditampilkan menggunakan `Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })`.

## Konsekuensi
- Perhitungan saldo awal, saldo berjalan, dan rekap laporan selalu eksak hingga satuan Rupiah tanpa galat pembulatan.
- Rentang `BIGINT` jauh melampaui kebutuhan keuangan sekolah (hingga triliunan Rupiah).
