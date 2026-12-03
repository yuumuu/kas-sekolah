# ADR-001: Arsitektur Single-Tenant (Satu Sekolah) Tanpa Alur Persetujuan

- **Status**: Diterima
- **Tanggal**: 25 Desember 2026
- **Terkait**: [PRD.md](../artifacts/PRD.md), [SRS.md](../artifacts/SRS.md) (Bagian 1.2, 2.3.1)

## Konteks
Produk ini dirancang khusus untuk mengelola buku kas satu sekolah dengan volume sekitar 20–100 transaksi per bulan. Tidak ada kebutuhan melayani banyak sekolah (SaaS multi-tenant) maupun alur persetujuan berjenjang karena bendahara adalah satu-satunya penginput.

## Keputusan
1. **Tanpa kolom `tenant_id` / `school_id`** di seluruh tabel transaksi dan master data. Profil sekolah disimpan dalam 1 baris di tabel `school_profiles`.
2. **Dua peran sederhana**: `bendahara` (boleh lebih dari satu akun: utama & cadangan) dan `pembaca` (opsional, hanya lihat). Tidak ada peran admin terpisah.
3. **Registrasi publik dimatikan (`FR-AUTH-07`)**; seluruh akun hanya dibuat oleh bendahara.

## Konsekuensi
- Skema database, query `LedgerService`, Policy otorisasi, dan pemeliharaan kode menjadi jauh lebih sederhana serta minim risiko kebocoran data lintas-tenant.
- Apabila di masa depan diperlukan dukungan banyak sekolah, hal tersebut menjadi pekerjaan terpisah (pemisahan instance atau migrasi arsitektur baru).
