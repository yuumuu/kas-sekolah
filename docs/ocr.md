# Panduan & Spesifikasi OCR — Buku Kas Sekolah

Status: **Fase 2 — F2-M2** (termasuk `FR-OCR-12` item/pajak/diskon & `FR-OCR-13` saran kategori) · Referensi: [PRD.md](artifacts/PRD.md) (Bagian 4, 9.3, 10), [SRS.md](artifacts/SRS.md) (Bagian 3.2–3.3, 4.5, 7.3), [ADR-003](adr/003-antrean-database-dan-mode-sinkron-ocr.md), [ADR-005](adr/005-gemini-ocr-provider-dan-sakelar-manual.md)

---

## 1. Arsitektur Penyedia (`OcrProvider`)

Seluruh integrasi OCR diisolasi di belakang antarmuka `App\Services\Ocr\Contracts\OcrProvider`:

```php
public function extract(array $imagePaths): OcrResult;
public function engineName(): string;
```

| Implementasi | Kapan Dipakai | Perilaku |
| --- | --- | --- |
| **`GeminiOcrProvider`** | `ocr_enabled = true` dan `OCR_DRIVER=gemini` | Mengirim 1–5 foto dalam **1 panggilan REST multimodal** ke endpoint `generateContent` dengan *structured JSON output* (`responseSchema`). Nama model dibaca dari `config('ocr.gemini.model')` (default `gemini-2.5-flash`), timeout dibatasi maksimal `25` detik (`max_execution_time` *shared hosting* umumnya `30` detik). |
| **`ManualOcrProvider`** | `ocr_enabled = false` **atau** `OCR_DRIVER=manual` | **Tidak mengirim data keluar server** (`FR-OCR-15`). Draf langsung masuk `needs_review` agar bendahara bisa mengisi manual dengan foto bukti tetap terlampir. |
| **`FakeOcrProvider`** | `OCR_DRIVER=fake` (pengembangan & uji otomatis) | Hasil deterministik berdasarkan nama berkas foto (`fail`/`error` → simulasi gagal; `tulis`/`handwritten` → tulis tangan; `lowconf` → keyakinan rendah; `nokeyword` → tanpa kata kunci; default → struk ATK Rp150.000). |

Pemilihan penyedia selalu melalui `App\Services\Ocr\OcrProviderManager::resolve()`.

---

## 2. Mode Eksekusi (`queue` vs `sync`)

Diatur melalui `config/ocr.php` (`OCR_EXECUTION_MODE`):

- **`queue` (default)**: status menjadi `queued`, `ProcessOcrScanJob` masuk antrean database dan diproses cron (`php artisan queue:work --stop-when-empty`). Klien melakukan *polling* otomatis (`usePoll`, interval 2,5 detik) pada `/scans/{id}` sampai status berpindah ke `needs_review` atau `failed`.
- **`sync`**: `ProcessOcrScanJob::dispatchSync()` dijalankan langsung saat unggah berlangsung (cocok bila interval cron *shared hosting* > 1 menit — `T7`).

`ProcessOcrScanJob` memakai `$tries = 1` agar saat terjadi gangguan jaringan/timeout, draf langsung berpindah ke status `failed` dengan pesan ramah dan formulir manual tetap dapat dipakai (`FR-OCR-10`).

---

## 3. Prompt & Skema JSON Ketat (`GeminiOcrProvider`)

Seluruh gambar (1 sampai 5 foto berurutan dari kuitansi panjang) dikirim dalam **satu permintaan** dengan instruksi anti-duplikasi:

- Menegaskan 1–5 foto adalah **satu** kuitansi yang sama — **jangan menghitung ganda** item/subtotal yang tumpang tindih antar foto sambungan.
- Mengekstrak:
  - `date` (`YYYY-MM-DD` atau `null`)
  - `total` (bilangan bulat Rupiah tanpa desimal atau `null`)
  - `vendor` (nama toko/penerima atau `null`)
  - `subtotal`, `discount`, `tax` (opsional, bilangan bulat Rupiah non-negatif atau `null` — `FR-OCR-12`)
  - `items` (opsional, array objek `{ name, qty, unit_price, subtotal }`, maks 50 item — `FR-OCR-12`)
  - `receipt_type` (`struk` | `nota_cetak` | `tulis_tangan` | `bukti_transfer` | `lainnya`)
  - `is_handwritten` (`boolean`)
  - `has_receipt_keywords` (`boolean`)
  - `raw_text` (`string|null`)
  - `notes` (`string|null`)
  - `confidence`: `{ date: number, total: number, vendor: number }` (rentang `0.0–1.0`)

**Aturan Privasi (`NFR-05`)**:
- API key dikirim melalui header `x-goog-api-key` (bukan query string URL) dan **tidak pernah** dicatat di log atau pesan error.
- **Hanya gambar kuitansi (yang sudah dihapus metadata EXIF via GD) dan prompt statis** yang dikirim — tanpa nama pengguna, email, maupun profil sekolah.
- Pada `DatabaseSeeder` produksi, `ocr_enabled` bawaan bernilai **`false`** sampai sekolah/yayasan memberikan persetujuan tertulis penggunaan Gemini API (disarankan tier berbayar).

---

## 4. Normalisasi, Ambang Keyakinan & Validasi Kata Kunci

`App\Services\Ocr\OcrNormalizer` menangani:

1. **Rupiah (`FR-OCR-04`, `BR-01`)**: mengubah format seperti `"Rp 150.000,-"`, `"150.000,00"`, `"150,000.00"`, `"150000.00"` menjadi integer positif (`<= 0` atau teks non-angka → `null`).
2. **Tanggal Indonesia (`FR-OCR-04`)**: mendukung `YYYY-MM-DD`, `DD/MM/YYYY`, `DD-MM-YY`, dan nama bulan Indonesia (`25 Des 2026`, `5 Januari 2026`, `17 Agu 2026`, divalidasi `checkdate()`).
3. **Sinkronisasi `receipt_type` & `is_handwritten`**: bila `is_handwritten = true` dan `receipt_type` kosong, otomatis diset `tulis_tangan`. Sebaliknya, bila bendahara mengubah `receipt_type` menjadi `tulis_tangan` di layar verifikasi, `is_handwritten` ikut bernilai `true`.
4. **Ambang Keyakinan (`FR-OCR-05`)**: bawaan **`0.75`** (`OCR_CONFIDENCE_THRESHOLD`). Field bernilai `null` atau berkeyakinan `< 0.75` masuk `low_confidence_fields` dan disorot kuning di layar verifikasi.
5. **Validasi Kata Kunci (`FR-OCR-06`)**: memeriksa kata kunci bukti pembayaran (`total`, `tunai`, `jumlah`, `bayar`, `subtotal`, `grand total`, `kembali`, `rp`, `nominal`, `transfer`, `berhasil`, `lunas`, `nota`, `kuitansi`, `kwitansi`, `struk`). **Tidak diberlakukan** pada kuitansi `tulis_tangan` atau mode `manual`.
6. **Saran Isi Manual (`FR-OCR-16`)**: `suggest_manual = true` bila mode `manual`, `is_handwritten`, terdapat ≥ 2 field berkeyakinan rendah, atau `keyword_warning = true`.
7. **Item Rinci, Pajak & Diskon (`FR-OCR-12`)**: `OcrNormalizer::normalizeNonNegativeRupiah()` menerima nilai `0` dan mengonversi diskon bertanda minus (mis. `"-Rp 10.000"`) menjadi besaran positif. `normalizeItems()` membatasi maks 50 item, membersihkan nama, menghitung `subtotal` item hilang dari `qty × unit_price`, serta menurunkan `subtotal` kuitansi dari jumlah item jika kosong. Perilaku `normalizeRupiah()` lama (wajib `> 0`) tetap tidak berubah.

---

## 4b. Saran Kategori Berbasis Kata Kunci (`FR-OCR-13`)

`App\Services\Ocr\CategorySuggestionService` (server) dan `resources/js/utils/categorySuggester.ts` (klien) menggunakan aturan bobot deterministik yang identik untuk menyarankan maksimal 3 kategori pengeluaran aktif:
- **Sumber & bobot**: nama toko/vendor (`3`), gabungan nama item (`2`), uraian transaksi (`2`), dan `raw_text` (`1`).
- **Kata kunci**: berasal dari kolom `categories.keywords` (dipisah koma, dikelola di `/pengaturan/kategori`), ditambah token cadangan dari nama kategori (bobot `1`, mengecualikan stopword seperti `dan`, `lainnya`, `untuk`, `biaya`).
- **Batas kata pendek**: kata kunci ≤ 3 karakter (`atk`, `pln`, `hvs`, `ac`, `bbm`) dicocokkan dengan batas kata Unicode agar tidak memicu positif palsu (mis. `atk` tidak cocok dengan `catatan`).
- **Integrasi `FR-OCR-08`**: menekan tombol **"Pilih"** saran kategori atau **"Isi Keterangan dari Item"** akan mengubah field form dan otomatis mereset centang konfirmasi bendahara.

---

## 5. Kompresi Gambar di Klien (`FR-OCR-02`)

Sebelum diunggah lewat `POST /scans`, `resources/js/utils/imageCompressor.ts` memperkecil foto di browser:
- Sisi terpanjang dibatasi maksimal **`1600 px`** (rasio aspek dijaga, gambar lebih kecil tidak diperbesar).
- Dienkode ulang sebagai **JPEG kualitas `0.82`** dengan latar putih (aman untuk PNG transparan).
- Di server, `AttachmentService::storeForOcrScan()` tetap memvalidasi MIME asli (`finfo`), menolak PDF/non-gambar, dan meng-encode ulang via GD agar seluruh **EXIF terhapus** (`NFR-04`).

---

## 6. Pembersihan Draf Kedaluwarsa (`ocr:prune-drafts`)

Perintah `FR-OCR-14` dijadwalkan harian pukul `02:00 WIB` di `routes/console.php`:

```powershell
# Simulasi tanpa menghapus
php artisan ocr:prune-drafts --dry-run

# Jalankan menggunakan pengaturan app_settings.ocr_draft_retention_days (bawaan 14 hari)
php artisan ocr:prune-drafts

# Override retensi sementara (hari)
php artisan ocr:prune-drafts --days=7
```

Perintah hanya menghapus `ocr_scans` yang **belum dikonfirmasi** (`confirmed_transaction_id IS NULL`) dan hanya menghapus `attachments` dengan `transaction_id IS NULL`. Scan yang sudah dikonfirmasi menjadi transaksi beserta bukti resminya **tidak pernah disentuh**.

---

## 7. Evaluasi Akurasi (`ocr:evaluate`) & Prosedur Golden Set

Setiap konfirmasi scan (kecuali `engine = manual`) menyimpan 3 baris perbandingan di tabel `ocr_corrections` (`date`, `total`, `vendor`) (`FR-OCR-11`).

```powershell
# Ringkasan akurasi seluruh jenis kuitansi di terminal
php artisan ocr:evaluate

# Filter rentang tanggal, jenis tertentu, dan ekspor CSV
php artisan ocr:evaluate --from=2026-12-01 --to=2026-12-31 --receipt-type=struk --csv=storage/app/ocr-eval.csv
```

**Kolom CSV**:
`receipt_type, scans_count, total_exact_matches, total_exact_pct, date_exact_matches, date_exact_pct, vendor_exact_matches, vendor_exact_pct, vendor_avg_similarity_pct, avg_processing_ms, p95_processing_ms`

**Prosedur Golden Set (PRD Bagian 4)**:
1. Kumpulkan minimal **100 kuitansi nyata** lintas jenis (`struk`, `nota_cetak`, `bukti_transfer`, `tulis_tangan`, `lainnya`) — boleh dimulai dari arsip kuitansi lama sekolah.
2. Pastikan bendahara memeriksa dan menyimpan nilai benar sebagai transaksi uji di lingkungan evaluasi (*staging*) menggunakan `GeminiOcrProvider` dengan model yang direncanakan untuk produksi.
3. Jalankan `php artisan ocr:evaluate --csv=storage/app/golden-set-eval.csv`.
4. Bandingkan baris **`ringkasan_cetak`** (`struk`, `nota_cetak`, `bukti_transfer`) terhadap target rilis:
   - Exact match **`total` ≥ 85%**
   - Exact match **`date` ≥ 85%**
   - Waktu proses **p95 ≤ 120.000 ms (2 menit)**
5. Baris **`tulis_tangan`** dilaporkan terpisah tanpa ambang rilis.
6. Catat hasil evaluasi aktual (tanggal, model Gemini, jumlah sampel, skor per jenis) pada bagian di bawah sebelum fitur OCR dibuka luas di produksi.

### Log Hasil Evaluasi Golden Set
*(Belum diisi — menunggu persetujuan penggunaan Gemini API `T2` dan pengumpulan ≥ 100 sampel kuitansi nyata sekolah pada M5/pilot.)*
