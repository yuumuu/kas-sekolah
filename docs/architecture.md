# Arsitektur Sistem — Buku Kas Sekolah

Status: **Fase 2 — F2-M3 Lengkap** (Anggaran vs Realisasi & Notifikasi *In-App*; M5 ditunda sementara) · Diperbarui setiap milestone · Referensi: [SRS.md](artifacts/SRS.md), [ADR-001..006](README.md)

---

## 1. Gambaran Umum

Buku Kas Sekolah adalah aplikasi web monolit **Laravel 13** dengan antarmuka **Vue 3 + TypeScript + Inertia.js + Tailwind CSS**. Pada lingkungan pengembangan terpasang **Laravel Boost (`laravel/boost ^2.0`, *dev-only*)** sebagai server MCP (`php artisan boost:mcp`) dan penyedia pedoman koding Laravel untuk asisten AI. Desain deployment dioptimalkan agar aman berjalan di *shared hosting* (tanpa Node.js di server, tanpa Redis, tanpa Supervisor permanen, dan penyimpanan berkas privat di luar folder publik).

```mermaid
flowchart LR
    subgraph Client["Browser / Ponsel Android (Vue 3 + TS + Inertia)"]
        UI["UI Presisi Attio + AppIcon (@icons-d2/vue)"]
        Pref["Preferensi Klien (localStorage)<br/>kas_theme · kas_icon_pack · kas_table_density"]
    end

    subgraph App["Laravel 13 Monolith (PHP >= 8.3 Wajib)"]
        MW["Middleware<br/>SecurityHeaders · EnsureUserIsActive · HandleInertiaRequests"]
        Ctrl["Thin Controllers + Policies + FormRequests"]
        SvcM1["Services M1–F2-M3 (Aktif)<br/>LedgerService (sumber tunggal saldo)<br/>TransactionService · TransferService<br/>BudgetService · AppNotificationService<br/>AttachmentService · ReportService<br/>ReportTemplateService · AccountingPeriodService<br/>MonthlyReportExport · AuditService<br/>UserManagementService · AccountService<br/>CategoryService · FundSourceService<br/>SchoolProfileService · AppSettingService<br/>OcrScanService · OcrProviderManager<br/>OcrNormalizer · CategorySuggestionService<br/>Gemini/Manual/Fake OcrProvider"]
        CmdM4["Job & Commands M4 (Aktif)<br/>ProcessOcrScanJob · ocr:prune-drafts<br/>ocr:evaluate"]
    end

    subgraph Infra["Penyimpanan & Latar Belakang"]
        DB[("MySQL 8 / MariaDB<br/>InnoDB · utf8mb4_unicode_ci")]
        Disk["Disk Privat: private_proofs<br/>(storage/app/private/proofs)"]
        Q["Queue Driver: database<br/>(cron atau mode sync)"]
        Gem["Gemini REST API<br/>(maks timeout 25 dtk)"]
    end

    Client --> MW --> Ctrl
    Ctrl --> SvcM1
    SvcM1 --> CmdM4
    SvcM1 --> DB & Disk
    CmdM4 --> DB & Disk & Q
    Q -->|"jika ocr_enabled=true"| Gem
```

---

## 2. Lapisan Aplikasi

| Lapisan | Lokasi | Tanggung Jawab |
| --- | --- | --- |
| **Routes** | `routes/web.php`, `routes/auth.php`, `routes/settings.php` | Definisi endpoint web & otentikasi (registrasi publik dimatikan `FR-AUTH-07`; tanpa rute `DELETE /transactions/{id}` `BR-05`). |
| **Middleware** | `app/Http/Middleware/` | Header keamanan (`NFR-03`), penolakan akun nonaktif di setiap request (`FR-AUTH-08`), dan data bersama Inertia (`auth.user`, `schoolProfile`, `appSettings`, `flash`). |
| **Policies** | `app/Policies/` | Otorisasi berbasis peran (`bendahara` vs `pembaca`) mengikuti SRS Lampiran A (`FR-AUTH-05`). |
| **Form Requests** | `app/Http/Requests/` | Validasi bentuk input dasar & otorisasi transaksi (`Store/Update/VoidTransactionRequest`). |
| **Controllers** | `app/Http/Controllers/` | Tipis (*thin*): otorisasi Policy, memanggil Service, lalu mengembalikan respon Inertia/redirect/stream privat. |
| **Services** | `app/Services/` | Seluruh logika bisnis, transaksi database, penguncian baris (`lockForUpdate()` berurutan ID — `NFR-08`), validasi `BR-*`, dan `AuditLog`. `LedgerService` adalah satu-satunya sumber kebenaran perhitungan saldo (tanpa pengurangan langsung di kolom `UNSIGNED BIGINT`). |
| **Exports & PDF** | `app/Exports/`, `resources/views/reports/monthly-pdf.blade.php` | Ekspor laporan multi-sheet Excel (`maatwebsite/excel ^4.0`) dan PDF A4 murni PHP (`barryvdh/laravel-dompdf ^3.1`) yang seluruh angkanya bersumber dari `ReportService` → `LedgerService`. |
| **Models & Enums** | `app/Models/`, `app/Enums/` | Pemetaan ORM 13 tabel domain dan PHP 8.3 Backed Enums (`UserRole`, `AccountType`, `CategoryType`, `CashNegativePolicy`, `ReceiptType`, `TransactionType`, `TransactionStatus`, `TransactionSource`). |
| **Frontend** | `resources/js/` | Vue 3 Composition API + TypeScript, token Attio (`resources/css/app.css`), utilitas format `id-ID` WIB, aturan murni `transactionRules.ts`, dan registry ikon dinamis `<AppIcon>`. |

---

## 3. Alur Pemrosesan OCR Ganda (`queue` vs `sync` — Aktif M4)

```mermaid
sequenceDiagram
    actor B as Bendahara
    participant UI as Browser (Vue 3)
    participant Srv as Laravel Controller
    participant DB as MySQL / MariaDB
    participant Q as Database Queue / Sync
    participant OCR as OcrProvider (Gemini / Manual / Fake)

    B->>UI: Unggah 1–5 foto kuitansi (kompresi klien)
    UI->>Srv: POST /scans
    Srv->>DB: Simpan ocr_scans (uploaded) & attachments (disk privat)
    alt app_settings.ocr_enabled == false
        Srv->>OCR: ManualOcrProvider (tanpa panggilan keluar)
        Srv->>DB: status = needs_review (kosong untuk isi manual)
    else execution_mode == "queue" (default)
        Srv->>DB: status = queued
        Srv-->>UI: 202 + redirect ke verifikasi (polling GET /scans/{id})
        Q->>OCR: extract(imagePaths[1..5]) (timeout <= 25 dtk)
        OCR-->>Q: OcrResult (JSON + confidence + receipt_type)
        Q->>DB: Normalisasi & simpan result_json (needs_review / failed)
    else execution_mode == "sync" (bila cron > 1 menit)
        Srv->>OCR: extract(imagePaths[1..5]) langsung (timeout <= 25 dtk)
        OCR-->>Srv: OcrResult
        Srv->>DB: status = needs_review / failed
        Srv-->>UI: Tampilkan layar verifikasi
    end
    B->>UI: Periksa, koreksi (reset centang FR-OCR-08), centang & simpan
    UI->>Srv: POST /scans/{id}/confirm
    Srv->>DB: 1 DB Transaction (transaksi + taut foto + ocr_corrections + audit_logs)
```

---

## 4. Batasan & Portabilitas Platform

- **Versi PHP Target**: `config.platform.php = "8.3.0"` di `composer.json`. **Laravel 13** dan **Pest 4** mensyaratkan **PHP ≥ 8.3** (tidak mendukung PHP 8.2), sehingga spesifikasi hosting wajib menyediakan minimal PHP 8.3. Lokal berjalan di PHP 8.4.28, namun seluruh kode menghindari sintaks khusus PHP 8.4.
- **Kompatibilitas Basis Data**: Menggunakan tipe `string` (bukan `ENUM` MySQL kaku), collation `utf8mb4_unicode_ci`, agregasi `SUM` positif terpisah (aman untuk `UNSIGNED BIGINT`), dan agregasi tanggal 6 bulan di PHP agar portabel antara MySQL 8 lokal dan MariaDB di *shared hosting*.
- **Build Aset**: Vite dijalankan di komputer pengembang (`npm run build`); *shared hosting* tidak memerlukan Node.js.
