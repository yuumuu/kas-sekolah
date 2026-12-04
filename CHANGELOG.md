# Changelog — Buku Kas Sekolah

Seluruh perubahan penting pada repositori ini dicatat berdasarkan milestone implementasi.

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
