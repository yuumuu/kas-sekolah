# Dokumentasi Basis Data — Buku Kas Sekolah

Status: **Fase 2 — F2-M3 Lengkap** (15 tabel domain: tambah `budgets` & `app_notifications`; M5 ditunda sementara) · Mesin: InnoDB · Charset/Collation: `utf8mb4` / `utf8mb4_unicode_ci`

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ transactions : "created_by / updated_by / voided_by"
    users ||--o{ ocr_scans : "user_id"
    users ||--o{ attachments : "uploaded_by"
    users ||--o{ accounting_periods : "closed_by / reopened_by"
    users ||--o{ audit_logs : "user_id"
    accounts ||--o{ transactions : "account_id"
    categories ||--o{ transactions : "category_id"
    categories ||--o{ categories : "parent_id"
    fund_sources ||--o{ transactions : "fund_source_id"
    transactions ||--o{ attachments : "transaction_id"
    ocr_scans ||--o{ attachments : "ocr_scan_id"
    ocr_scans ||--o{ ocr_corrections : "ocr_scan_id"
    ocr_scans |o--o| transactions : "confirmed_transaction_id"
```

---

## 2. Kamus Data (13 Tabel Domain)

> Seluruh kolom status/tipe memakai `VARCHAR` (bukan `ENUM` MySQL) agar migrasi tetap portabel ke **MariaDB** maupun **MySQL 8**. Seluruh nominal Rupiah memakai `BIGINT` (`BR-01`).

### 2.1 `users`
| Kolom | Tipe | Aturan | Keterangan |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | PK | Identitas pengguna |
| `name` | `VARCHAR(255)` | NOT NULL | Nama lengkap |
| `email` | `VARCHAR(255)` | UNIQUE | Email login |
| `email_verified_at` | `TIMESTAMP` | NULL | Waktu verifikasi email |
| `password` | `VARCHAR(255)` | NOT NULL | Hash kata sandi |
| `role` | `VARCHAR(20)` | default `'pembaca'` | `bendahara` atau `pembaca` |
| `is_active` | `BOOLEAN` | default `true` | Jika `false`, ditolak tiap request (`FR-AUTH-08`) |
| `last_login_at` | `TIMESTAMP` | NULL | Waktu login sukses terakhir |
| `remember_token`, `timestamps` | — | — | Bawaan Laravel |

Indeks: `(role, is_active)`.

### 2.2 `school_profiles` (1 baris)
`id`, `name VARCHAR(150)`, `address TEXT NULL`, `logo_path VARCHAR(255) NULL`, `treasurer_name VARCHAR(150) NULL`, `principal_name VARCHAR(150) NULL`, `timestamps`.

### 2.3 `app_settings` (1 baris)
| Kolom | Tipe | Default | Keterangan |
| --- | --- | --- | --- |
| `receipt_required_threshold` | `BIGINT UNSIGNED` | `100000` | Ambang wajib bukti kas keluar (`0` = nonaktif, `BR-13`) |
| `max_upload_size_mb` | `TINYINT UNSIGNED` | `10` | Batas ukuran berkas unggah (MB) |
| `max_scan_photos` | `TINYINT UNSIGNED` | `5` | Maksimal foto per scan (`FR-OCR-01`) |
| `cash_negative_policy` | `VARCHAR(10)` | `'warn'` | `warn` atau `block` (`BR-06`) |
| `allow_future_transaction_date` | `BOOLEAN` | `false` | Izinkan tanggal masa depan (`BR-08`) |
| `ocr_enabled` | `BOOLEAN` | `false` | Sakelar OCR (default produksi **`false`**) |
| `ocr_draft_retention_days` | `SMALLINT UNSIGNED` | `14` | Retensi draf belum dikonfirmasi (`FR-OCR-14`) |

### 2.4 `accounts`
`id`, `name VARCHAR(120)`, `type VARCHAR(10)` (`bank` \| `cash`), `opening_balance BIGINT` (bertanda, `BR-01`), `opening_date DATE`, `is_active BOOLEAN`, `timestamps`.
- Indeks: `(type, is_active)`.
- Integritas: **`BR-12`** — `opening_balance` dan `opening_date` dikunci di `AccountService` begitu ada transaksi apa pun pada akun itu (termasuk `void`).

### 2.5 `fund_sources`
`id`, `name VARCHAR(120) UNIQUE`, `is_active BOOLEAN`, `timestamps`.
- Integritas: **`BR-07`** — tidak boleh dihapus bila sudah dipakai transaksi.

### 2.6 `categories`
`id`, `name VARCHAR(120)`, `type VARCHAR(10)` (`in` \| `out`), `parent_id FK NULL` (self, `nullOnDelete`), `keywords TEXT NULL` (daftar kata kunci dipisah koma, lowercase & unik, untuk saran kategori OCR `FR-OCR-13`, F2-M2), `is_active BOOLEAN`, `timestamps`.
- Indeks: `(type, is_active)`.
- Integritas: **`BR-07`** — tidak boleh dihapus / diubah tipenya bila sudah dipakai transaksi atau punya sub-kategori.

### 2.7 `transactions`
`id`, `account_id FK (restrict)`, `category_id FK (restrict)`, `fund_source_id FK NOT NULL (restrict, BR-10)`, `type VARCHAR(10)` (`in` \| `out`), `trx_date DATE`, `amount BIGINT UNSIGNED (BR-01)`, `description VARCHAR(500)`, `counterparty VARCHAR(150) NULL`, `reference_no VARCHAR(100) NULL`, `status VARCHAR(15)` (`posted` \| `void`), `source VARCHAR(15)` (`manual` \| `ocr` \| `transfer`), `transfer_group_id CHAR(36) NULL` (UUID pasangan transfer, F2-M1), `transfer_pair_id FK NULL` (self-reference `transactions.id`, `nullOnDelete`, F2-M1), `void_reason TEXT NULL`, `voided_at TIMESTAMP NULL`, `created_by FK`, `updated_by FK NULL`, `voided_by FK NULL`, `timestamps`.
- Indeks: `(trx_date, id)`, `(account_id, trx_date, id)`, `(fund_source_id, trx_date)`, `(status, trx_date)`, `(transfer_group_id)`.
- Integritas: **`FR-TRX-08`** — kedua sisi transfer memakai `transfer_group_id` sama, `transfer_pair_id` saling menunjuk, tidak bisa diubah satu sisi, dan `void` membatalkan keduanya sekaligus dalam 1 `DB::transaction()`.

### 2.8 `ocr_scans`
`id`, `user_id FK`, `status VARCHAR(20)` (`uploaded` \| `queued` \| `processing` \| `needs_review` \| `confirmed` \| `discarded` \| `failed`), `engine VARCHAR(50) NULL`, `engine_version VARCHAR(50) NULL`, `receipt_type VARCHAR(30) NULL` (`struk` \| `nota_cetak` \| `tulis_tangan` \| `bukti_transfer` \| `lainnya`), `is_handwritten BOOLEAN default false`, `raw_text LONGTEXT NULL`, `result_json JSON NULL`, `confidence_json JSON NULL`, `processing_ms INT UNSIGNED NULL`, `error TEXT NULL`, `confirmed_transaction_id FK NULL`, `timestamps`.
- Indeks: `(status, created_at)`, `(user_id, status)`, `(receipt_type)`.

### 2.9 `attachments`
`id`, `transaction_id FK NULL`, `ocr_scan_id FK NULL`, `sort_order SMALLINT UNSIGNED`, `disk VARCHAR(50) default 'private_proofs'`, `path VARCHAR(255)`, `original_name VARCHAR(255)`, `mime VARCHAR(100)`, `size INT UNSIGNED`, `sha256 CHAR(64)`, `uploaded_by FK`, `timestamps`.
- Indeks: `(sha256)`, `(transaction_id, sort_order)`, `(ocr_scan_id, sort_order)`.

### 2.10 `ocr_corrections`
`id`, `ocr_scan_id FK (cascade)`, `field VARCHAR(30)`, `ocr_value TEXT NULL`, `final_value TEXT NULL`, `created_at TIMESTAMP`.
- Indeks: `(ocr_scan_id, field)`.

### 2.11 `accounting_periods`
`id`, `period CHAR(7) UNIQUE` (`YYYY-MM`), `status VARCHAR(10)` (`open` \| `closed`), `closed_by FK NULL`, `closed_at TIMESTAMP NULL`, `reopen_reason TEXT NULL`, `reopened_by FK NULL`, `reopened_at TIMESTAMP NULL`, `timestamps`.

### 2.12 `report_templates`
`id`, `name VARCHAR(120)`, `config JSON`, `is_default BOOLEAN`, `timestamps`.

### 2.13 `audit_logs` (*Append-Only*)
`id`, `user_id FK NULL`, `entity_type VARCHAR(80)`, `entity_id BIGINT UNSIGNED`, `action VARCHAR(50)`, `old_values JSON NULL`, `new_values JSON NULL`, `ip VARCHAR(45) NULL`, `created_at TIMESTAMP` (tanpa `updated_at`).
- Indeks: `(entity_type, entity_id)`, `(created_at)`.

---

## 3. Tabel Tambahan Fase 2 (F2-M3)

### 3.1 `budgets`
`id`, `category_id FK (restrict)`, `period_type VARCHAR(10)` (`monthly` \| `yearly`), `period_key VARCHAR(7)` (`YYYY-MM` \| `YYYY`), `amount BIGINT UNSIGNED`, `notes VARCHAR(300) NULL`, `created_by FK`, `updated_by FK NULL`, `timestamps`.
- Unik: `(category_id, period_type, period_key)`. Indeks: `(period_type, period_key)`.
- Realisasi mengecualikan transaksi `void` (`BR-02`) dan transaksi `transfer` (A2).

### 3.2 `app_notifications`
`id`, `user_id FK (cascade)`, `type VARCHAR(40)`, `severity VARCHAR(15)` (`info` \| `success` \| `warning` \| `danger`), `title VARCHAR(150)`, `message VARCHAR(500)`, `link_url VARCHAR(255) NULL`, `dedupe_key VARCHAR(120) NULL`, `read_at TIMESTAMP NULL`, `created_at TIMESTAMP`.
- Indeks: `(user_id, read_at, created_at)`, `(user_id, dedupe_key)`.

---

## 4. Tabel Pendukung Bawaan Laravel
- `password_reset_tokens`, `sessions` (driver sesi `database`), `cache` & `cache_locks`, serta `jobs`, `job_batches`, `failed_jobs` (antrean `database` untuk OCR & pembersihan draf).
