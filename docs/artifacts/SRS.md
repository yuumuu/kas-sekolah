# SRS — Buku Kas Sekolah dengan Pemindaian Kuitansi OCR

Versi 0.3 (draf) · 25 Desember 2026 · Penyusun: Haidar · Mengikuti struktur umum IEEE 830 / ISO 29148 · Pasangan dokumen: PRD Buku Kas Sekolah

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menspesifikasikan kebutuhan perangkat lunak Buku Kas Sekolah: aplikasi web pencatatan kas sekolah dengan fitur pindai kuitansi berbasis OCR. Pembaca: developer, penguji, dan pemangku kepentingan sekolah.

### 1.2 Ruang lingkup

Sistem mencakup autentikasi dan peran, master data (akun, kategori, sumber dana, template laporan), transaksi kas masuk dan keluar, lampiran bukti, buku kas dengan saldo berjalan, dashboard, laporan bulanan, pindai kuitansi OCR, tutup periode, dan audit log. Sistem melayani satu sekolah dan tidak memiliki alur persetujuan (bendahara adalah satu-satunya penginput). Cakupan fase mengikuti PRD Bagian 6; kebutuhan bertanda **M** (Must) untuk MVP, **S** (Should) dan **C** (Could) untuk fase berikutnya.

### 1.3 Definisi

| Istilah | Arti |
| --- | --- |
| Akun | Tempat dana: "Rekening sekolah", "Kas tunai", dan seterusnya |
| Periode | Satu bulan kalender (format YYYY-MM) |
| Saldo berjalan | Saldo setelah setiap transaksi, urut tanggal lalu ID |
| Draf scan | Hasil OCR yang belum dikonfirmasi dan belum memengaruhi saldo |
| Void | Pembatalan transaksi tanpa menghapus datanya |
| Golden set | Kumpulan kuitansi berlabel manual untuk mengukur akurasi OCR |

### 1.4 Referensi

- Prototipe `Buku_Kas_Sekolah.html` (perilaku UI dan perhitungan saldo).
- Suhandana Ariawan Andi dkk., "Implementasi Teknologi OCR dan Deep Learning pada Aplikasi Mobile untuk Otomatisasi Pencatatan Keuangan Pribadi Berbasis Struk", Jurnal JTIK 10(2), April 2026, 550–564, DOI 10.35870/jtik.v10i2.5230 (acuan pipeline OCR; lihat Lampiran C untuk catatan kehati-hatian).

## 2. Deskripsi Umum

### 2.1 Perspektif produk

Aplikasi web mandiri (monolit Laravel dengan antarmuka Vue lewat Inertia). Layanan OCR dipisahkan di belakang antarmuka internal sehingga mesin OCR dapat diganti.

### 2.2 Karakteristik pengguna

Peran: bendahara (akses penuh; boleh lebih dari satu akun untuk bendahara utama dan cadangan) dan pembaca (opsional, hanya lihat); rincian di PRD Bagian 5 dan matriks hak akses Lampiran A. Pengguna utama bukan ahli teknologi dan banyak memakai ponsel Android.

### 2.3 Batasan

- Stack: Laravel 12 dengan Vue 3 + TypeScript + Inertia.js + Tailwind CSS (starter kit Laravel Vue), MySQL 8 atau MariaDB setara. PHP target 8.3 atau lebih baru; versi minimum dikunci setelah T1 terjawab dan `config.platform.php` di composer.json mengikuti PHP hosting.
- Seluruh nominal dalam Rupiah bulat (tanpa desimal).
- Data keuangan sekolah bersifat sensitif; penyimpanan di wilayah dan penyedia yang disepakati (T3).

* Target deployment kemungkinan shared hosting (belum dikonfirmasi): tanpa proses latar belakang permanen, tanpa Redis, akses shell belum pasti. Aset frontend dibangun dengan Vite di mesin pengembang lalu diunggah; antrean memakai driver database yang dijalankan cron.

### 2.3.1 Asumsi dan ketergantungan

- Aplikasi untuk satu sekolah; tidak ada kolom tenant. Bila kelak dipakai banyak sekolah, itu menjadi pekerjaan terpisah.
- Volume sekitar 20–100 transaksi per bulan.
- Bendahara (utama dan cadangan) memiliki ponsel dengan kamera dan koneksi internet.
- Kuitansi dapat berupa semua jenis (struk, tulis tangan, nota cetak, bukti transfer) berhuruf latin dan berbahasa Indonesia; kondisi sebenarnya di lapangan belum diketahui.
- Penerimaan SPP dicatat agregat per hari sebagai kas masuk biasa.

## 3. Arsitektur Sistem

### 3.1 Komponen

| Komponen | Teknologi | Tanggung jawab |
| --- | --- | --- |
| Aplikasi web | Laravel 12 + Inertia (Vue 3, TypeScript, Tailwind); aset dibangun lokal dengan Vite | UI, validasi, otorisasi, controller tipis |
| Lapisan layanan | `LedgerService`, `TransactionService`, `AttachmentService`, `ReportService`, `AccountingPeriodService`, `AuditService` | logika bisnis; `LedgerService` adalah sumber tunggal saldo untuk dashboard, buku kas, dan laporan |
| Basis data | MySQL atau MariaDB (InnoDB, utf8mb4) | data transaksi dan metadata |
| Penyimpanan berkas | Disk privat Laravel `private_proofs` di luar folder publik | bukti dan foto kuitansi |
| Antrean | Laravel Queue driver database; cron menjalankan `queue:work --stop-when-empty` | proses OCR dan pembersihan draf |
| Layanan OCR | `OcrProvider`: `GeminiOcrProvider`, `ManualOcrProvider`, `FakeOcrProvider` | ekstraksi total, tanggal, toko dari 1 sampai 5 gambar |
| PDF dan Excel | DomPDF (murni PHP) dan Laravel Excel 4.x | ekspor laporan |

### 3.2 Opsi layanan OCR (keputusan: Gemini API)

Paper acuan memakai pipeline: preprocessing gambar (resize 640×640, grayscale, denoising, adaptive threshold), deteksi area tabel dengan YOLOv8, OCR pada area terpotong, lalu pasca-pemrosesan regex menjadi JSON. Untuk MVP ini kebutuhan ekstraksinya lebih sempit (total, tanggal, toko), sehingga tersedia beberapa opsi:

| Opsi | Status | Catatan |
| --- | --- | --- |
| A. API OCR cloud multimodal (Gemini API) | dipilih | satu-satunya yang realistis dari shared hosting; satu panggilan REST untuk semua foto scan; perlu persetujuan sekolah dan biaya per gambar |
| B. OCR di browser (Tesseract.js) | cadangan bila cloud ditolak | data tetap di perangkat; akurasi lebih rendah, terutama tulis tangan |
| C. Tesseract atau YOLO + OCR di server sendiri | tidak dipakai | butuh server terpisah dan dataset pelatihan; tidak tersedia di shared hosting |
| D. Tanpa OCR (unggah foto, isi manual) | selalu tersedia | dipakai otomatis saat sakelar OCR dimatikan atau OCR gagal |

Keputusan: `OcrProvider` dengan `GeminiOcrProvider` sebagai penyedia cloud (nama model dibaca dari konfigurasi, awalnya `gemini-2.5-flash`, karena nama model dapat berubah), `ManualOcrProvider` (dipakai otomatis saat OCR dimatikan), dan `FakeOcrProvider` (pengembangan dan uji). Satu panggilan REST mengirim semua foto scan dengan skema JSON ketat; instruksi mencegah penghitungan ganda pada foto sambungan kuitansi panjang. Gunakan tier API berbayar, periksa syarat penggunaan data, dan kirim gambar saja tanpa identitas pengguna. Penyedia kedua dipertimbangkan bila akurasi pada golden set belum cukup.

### 3.3 Alur pemrosesan scan

Status `ocr_scans`: `uploaded` → `queued` → `processing` → `needs_review` → `confirmed` atau `discarded`; cabang `failed` dari `processing`. Hanya status `confirmed` yang membentuk transaksi.

Urutan: (1) klien mengunggah satu atau beberapa gambar (kuitansi panjang diproses sebagai satu scan); (2) server memvalidasi dan menyimpan berkas privat serta membuat record scan; (3) job antrean (atau pemanggilan langsung bila interval cron panjang, T7) memanggil `OcrProvider`; (4) hasil dinormalisasi (angka Rupiah, tanggal ke ISO) dan disimpan sebagai `result_json`; (5) klien memantau status (polling); (6) bendahara memeriksa dan mengonfirmasi, server membuat transaksi dalam satu transaksi database.

## 4. Kebutuhan Fungsional

### 4.1 Autentikasi dan pengguna (AUTH)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-AUTH-01 | Login email dan kata sandi; kata sandi di-hash (bcrypt atau argon2) | M |
| FR-AUTH-02 | Pembatasan percobaan login (rate limiting) | M |
| FR-AUTH-03 | Lupa dan reset kata sandi lewat email | M |
| FR-AUTH-04 | Bendahara menambah dan menonaktifkan akun bendahara cadangan dan pembaca; tidak dapat menonaktifkan diri sendiri atau bendahara aktif terakhir | M |
| FR-AUTH-05 | Otorisasi berbasis peran lewat Laravel Policy | M |
| FR-AUTH-06 | Autentikasi dua faktor opsional | C |
| FR-AUTH-07 | Registrasi publik dinonaktifkan; akun hanya dibuat oleh bendahara | M |
| FR-AUTH-08 | Akun nonaktif ditolak pada setiap request (middleware), termasuk sesi yang sedang berjalan | M |

### 4.2 Master data (MST)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-MST-01 | CRUD akun dengan saldo awal dan tanggal saldo awal; saldo awal dikunci setelah ada transaksi pada akun itu (koreksi lewat transaksi koreksi) | M |
| FR-MST-02 | CRUD kategori dengan tipe (masuk atau keluar); kategori yang sudah dipakai hanya dapat dinonaktifkan | M |
| FR-MST-03 | Profil sekolah (nama, alamat, logo, nama bendahara dan kepala sekolah) untuk kop laporan | M |
| FR-MST-04 | Pengaturan umum: ambang wajib bukti (bawaan Rp100.000; 0 = nonaktif), ukuran maksimum berkas (10 MB), jumlah foto maksimum per scan (5), kebijakan Kas Tunai negatif (warn atau block, bawaan warn), izin tanggal masa depan (bawaan tidak), OCR aktif, retensi draf scan (14 hari) | M |
| FR-MST-05 | CRUD sumber dana (misalnya BOS, SPP, donasi, komite); sumber dana yang sudah dipakai hanya dapat dinonaktifkan | M |
| FR-MST-06 | Template laporan: CRUD preset, duplikasi, dan set default; konfigurasi berisi kop, judul, subjudul, bagian rekap dan daftar bukti, serta blok tanda tangan | M |

### 4.3 Transaksi (TRX)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-TRX-01 | Tambah transaksi: jenis, tanggal, akun, nominal, kategori, sumber dana (wajib), keterangan | M |
| FR-TRX-02 | Untuk pengeluaran: kolom penerima atau toko dan nomor referensi opsional | M |
| FR-TRX-03 | Ubah transaksi selama periode terbuka (periode lama dan baru harus terbuka bila tanggal dipindah); simpan nilai lama dan baru di audit log | M |
| FR-TRX-04 | Void transaksi dengan alasan wajib; tidak ada penghapusan permanen | M |
| FR-TRX-05 | Lampiran bukti: gambar atau PDF; satu transaksi boleh banyak lampiran | M |
| FR-TRX-06 | Bukti wajib untuk pengeluaran di atas atau sama dengan ambang pengaturan (BR-13) | M |
| FR-TRX-07 | Peringatan duplikat (tidak memblokir): hash berkas sama, atau kombinasi tanggal, nominal, dan penerima sama | M |
| FR-TRX-08 | Transfer antar akun (dua transaksi berpasangan) | S |
| FR-TRX-09 | Peringatan dan konfirmasi saat saldo Kas Tunai menjadi negatif; blokir bila diatur demikian (BR-06) | M |

### 4.4 Buku kas dan dashboard (LED)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-LED-01 | Saldo awal periode = saldo awal akun + jumlah bertanda semua transaksi aktif sebelum periode | M |
| FR-LED-02 | Saldo berjalan dihitung dalam urutan tanggal lalu ID | M |
| FR-LED-03 | Dashboard: saldo akhir, saldo awal, kas masuk, kas keluar, grafik arus kas | M |
| FR-LED-04 | Filter periode (bulan) dan akun (semua atau satu akun) | M |
| FR-LED-05 | Halaman Kas Masuk dan Kas Keluar menampilkan daftar tersaring dengan saldo berjalan tetap benar | M |
| FR-LED-06 | Detail transaksi: data, bukti, pelaku, riwayat perubahan | M |
| FR-LED-07 | Pencarian dan penyaringan lanjutan (kategori, rentang nominal, teks) | S |

### 4.5 Pindai kuitansi (OCR)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-OCR-01 | Ambil foto lewat kamera perangkat atau pilih dari galeri; format JPG, PNG, WebP; maksimum 10 MB per foto; satu scan berisi 1 sampai 5 foto untuk kuitansi panjang | M |
| FR-OCR-02 | Kompres dan perkecil gambar di klien sebelum unggah (sisi terpanjang 1600 px, JPEG kualitas 0,82) | M |
| FR-OCR-03 | Pemrosesan asinkron lewat antrean database yang dijalankan cron; bila interval cron lebih dari 1 menit, proses langsung dengan indikator berjalan (T7); status ditampilkan ke pengguna | M |
| FR-OCR-04 | Ekstraksi minimal: tanggal, total, nama toko; hasil dinormalisasi | M |
| FR-OCR-05 | Setiap field membawa nilai keyakinan; field di bawah ambang 0,75 (dapat diatur) disorot | S |
| FR-OCR-06 | Validasi kata kunci dokumen (misalnya "total", "tunai", "jumlah"); tidak diberlakukan pada tulis tangan | S |
| FR-OCR-07 | Layar verifikasi: bandingkan gambar dan field berdampingan (desktop) atau foto yang dapat digeser dan diperbesar (mobile) | M |
| FR-OCR-08 | Mengubah field apa pun mereset centang konfirmasi; tombol simpan aktif hanya jika centang aktif | M |
| FR-OCR-09 | Konfirmasi membuat transaksi pengeluaran (source = ocr), melampirkan semua foto, mencatat selisih ke koreksi, dan menulis audit log dalam satu transaksi database | M |
| FR-OCR-10 | Jika OCR gagal atau time-out, tampilkan pesan dan buka form manual dengan foto tetap terlihat | M |
| FR-OCR-11 | Simpan koreksi (nilai OCR vs nilai final) untuk mengukur akurasi | M |
| FR-OCR-12 | Ekstraksi item rinci, pajak, dan diskon | C |
| FR-OCR-13 | Saran kategori berbasis kata kunci toko atau item | C |
| FR-OCR-14 | Draf yang tidak dikonfirmasi dibersihkan setelah masa retensi (bawaan 14 hari) lewat perintah terjadwal harian, termasuk berkas fisiknya | S |
| FR-OCR-15 | Mode tanpa OCR: unggah foto sebagai bukti lalu isi form manual; sakelar pengaturan menonaktifkan pengiriman gambar ke layanan OCR | M |
| FR-OCR-16 | Untuk kuitansi tulis tangan atau foto buruk, tandai (is\_handwritten, keyakinan rendah) dan sarankan isi manual | S |
| FR-OCR-17 | Perintah evaluasi akurasi (`ocr:evaluate`): membandingkan nilai OCR dan nilai final dari data koreksi per jenis kuitansi; keluaran ringkasan dan CSV | M |

### 4.6 Laporan (RPT)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-RPT-01 | Laporan bulanan: kop, periode, saldo awal, rincian, total masuk dan keluar, saldo akhir | M |
| FR-RPT-02 | Rekap per kategori, per akun, dan per sumber dana (arus masuk dan keluar periode, tanpa saldo berjalan per sumber dana) | M |
| FR-RPT-03 | Blok tanda tangan bendahara dan kepala sekolah | M |
| FR-RPT-04 | Cetak lewat browser dengan gaya cetak yang menyembunyikan navigasi | M |
| FR-RPT-05 | Ekspor PDF dan Excel dengan angka identik dengan tampilan | M |
| FR-RPT-06 | Daftar lampiran atau nomor bukti pada laporan | S |
| FR-RPT-07 | Laporan dibuat dari template yang dapat dipilih (FR-MST-06); template baru, misalnya format BOS, ditambahkan saat contohnya tersedia | M |

### 4.7 Kontrol dan audit (AUD)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-AUD-01 | Tutup periode oleh bendahara; periode tertutup menolak tambah, ubah, dan void | M |
| FR-AUD-02 | Buka kembali periode dengan alasan wajib dan tercatat | M |
| FR-AUD-03 | Audit log append-only: pengguna, waktu, entitas, aksi, nilai lama dan baru | M |
| FR-AUD-04 | Halaman riwayat audit untuk bendahara dan pembaca, dapat difilter | S |

## 5. Aturan Bisnis

| ID | Aturan |
| --- | --- |
| BR-01 | Nominal adalah bilangan bulat Rupiah > 0, disimpan sebagai `BIGINT` (tanpa floating point) |
| BR-02 | Pengeluaran menurunkan saldo akun, penerimaan menaikkan; transaksi berstatus void tidak dihitung |
| BR-03 | Draf scan tidak memengaruhi saldo sampai dikonfirmasi |
| BR-04 | Transaksi pada periode tertutup tidak dapat diubah; koreksi lewat buka periode atau transaksi koreksi |
| BR-05 | Tidak ada penghapusan permanen transaksi; hanya void |
| BR-06 | Saldo Kas Tunai yang menjadi negatif: peringatan dan konfirmasi (bawaan), atau blokir bila diatur |
| BR-07 | Kategori dan sumber dana yang sudah terpakai tidak boleh dihapus, hanya dinonaktifkan |
| BR-08 | Tanggal transaksi tidak boleh di masa depan (kecuali diizinkan di pengaturan) dan tidak boleh sebelum tanggal saldo awal akun |
| BR-09 | Berkas bukti hanya dapat diakses pengguna terautentikasi yang berhak |
| BR-10 | Setiap transaksi wajib memiliki satu sumber dana; rekap per sumber dana hanya memuat arus masuk dan keluar periode, tanpa saldo berjalan terpisah |
| BR-11 | Template laporan hanya mengatur tampilan dan susunan; angka selalu dihitung dari data transaksi |
| BR-12 | Saldo awal akun dikunci setelah ada transaksi pada akun itu |
| BR-13 | Bukti wajib untuk pengeluaran dengan nominal ≥ ambang pengaturan (bawaan 100000; 0 menonaktifkan) |
| BR-14 | Penerimaan SPP dicatat agregat per hari sebagai kas masuk biasa |

## 6. Model Data

| Tabel | Kolom utama |
| --- | --- |
| `school_profiles` | id (satu baris), name, address, logo\_path, treasurer\_name, principal\_name |
| `app_settings` | id (satu baris), receipt\_required\_threshold, max\_upload\_size\_mb, max\_scan\_photos, cash\_negative\_policy (warn atau block), allow\_future\_transaction\_date, ocr\_enabled, ocr\_draft\_retention\_days |
| `users` | id, name, email, password, role (bendahara atau pembaca), is\_active, last\_login\_at |
| `accounts` | id, name, type (bank atau cash), opening\_balance, opening\_date, is\_active |
| `fund_sources` | id, name, is\_active |
| `categories` | id, name, type (in atau out), parent\_id, is\_active |
| `transactions` | id, account\_id, category\_id, fund\_source\_id (NOT NULL), type, trx\_date, amount, description, counterparty, reference\_no, status (posted atau void), source (manual atau ocr), void\_reason, voided\_at, created\_by, updated\_by, voided\_by, timestamps |
| `attachments` | id, transaction\_id (nullable), ocr\_scan\_id (nullable), sort\_order, disk, path, original\_name, mime, size, sha256, uploaded\_by |
| `ocr_scans` | id, user\_id, status, engine, engine\_version, raw\_text, result\_json, confidence\_json, is\_handwritten, processing\_ms, error, confirmed\_transaction\_id |
| `ocr_corrections` | id, ocr\_scan\_id, field (date, total, vendor), ocr\_value, final\_value, created\_at |
| `accounting_periods` | id, period (YYYY-MM, unik), status (open atau closed), closed\_by, closed\_at, reopen\_reason, reopened\_by, reopened\_at |
| `report_templates` | id, name, config (JSON: kop, judul, subjudul, bagian, blok tanda tangan), is\_default |
| `audit_logs` | id, user\_id, entity\_type, entity\_id, action, old\_values (JSON), new\_values (JSON), ip, created\_at (append-only, tanpa updated\_at) |

Indeks yang disarankan: `transactions(trx_date, id)`, `transactions(account_id, trx_date)`, `transactions(fund_source_id, trx_date)`, `attachments(sha256)`, `ocr_scans(status)`.

Relasi: `transactions` → `accounts`, `categories`, dan `fund_sources`; `attachments` berelasi ke `transactions` dan `ocr_scans` (satu scan boleh banyak lampiran); `audit_logs` merujuk entitas secara polimorfik.

## 7. Kebutuhan Antarmuka

### 7.1 Antarmuka pengguna

- Tata letak mengikuti prototipe: sidebar (Dashboard, Kas Masuk, Kas Keluar, Buku Kas, Laporan Bulanan), header, filter akun dan bulan, tombol "Pindai kuitansi" dan "Tambah transaksi".
- Responsif: sidebar menjadi bar atas pada layar ≤ 700 px; tabel dapat digulir horizontal.
- Kamera: input file dengan atribut `capture` untuk membuka kamera belakang di ponsel.
- Bahasa Indonesia; `Intl` locale `id-ID` untuk Rupiah dan tanggal.

### 7.2 Rute aplikasi (Inertia)

| Metode dan rute | Fungsi |
| --- | --- |
| GET `/dashboard` | ringkasan periode |
| GET `/kas-masuk`, `/kas-keluar`, `/buku-kas` | daftar transaksi |
| resource `/transactions` | tambah, ubah, detail, void |
| GET `/attachments/{id}` | unduh bukti (terotorisasi) |
| GET `/scans/create`, POST `/scans` | halaman pindai; unggah 1 sampai 5 gambar, buat scan |
| GET `/scans/{id}` | status dan hasil (polling) |
| POST `/scans/{id}/confirm` | konfirmasi menjadi transaksi |
| DELETE `/scans/{id}` | buang draf |
| GET `/laporan/bulanan` dan `/laporan/bulanan/export` | tampilan dan ekspor (PDF, Excel), dengan parameter template |
| GET `/audit-log` | riwayat perubahan (baca saja) |
| `/pengaturan/profil`, `/pengaturan/umum`, `/pengaturan/pengguna` (alias `/pengaturan/pembaca`), `/pengaturan/akun`, `/pengaturan/kategori`, `/pengaturan/sumber-dana`, `/pengaturan/template`, `/pengaturan/periode` | pengelolaan oleh bendahara |

### 7.3 Antarmuka internal OCR

`OcrProvider::extract(array $imagePaths): OcrResult` menerima 1 sampai 5 gambar per scan; `OcrResult` berisi `date`, `total`, `vendor`, `is_handwritten`, `has_receipt_keywords`, `raw_text`, `confidence` per field, `engine`, `engine_version`, dan `items[]` (Fase 2). Normalizer mengubah angka Rupiah dan tanggal Indonesia ke bentuk baku dan menandai field di bawah ambang keyakinan. Penukaran penyedia hanya lewat konfigurasi (`config/ocr.php`).

## 8. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
| --- | --- | --- |
| NFR-01 | Kinerja | Halaman buku kas dimuat p95 ≤ 2 detik sampai 1.000 transaksi per periode (volume nyata sekitar 20–100 per bulan; angka ini batas tumbuh) |
| NFR-02 | Kinerja | Pemrosesan OCR per scan ≤ 2 menit p95, termasuk jeda antrean akibat cron (divalidasi saat pilot) |
| NFR-03 | Keamanan | HTTPS wajib; CSRF dan sesi aman (bawaan Laravel); pencegahan XSS dan SQL injection; header keamanan; `.env` dan penyimpanan berkas di luar folder publik |
| NFR-04 | Keamanan | Validasi berkas: tipe MIME sebenarnya, ukuran, nama acak; metadata EXIF dihapus dari salinan yang dipakai; akses lewat rute terotorisasi |
| NFR-05 | Privasi | Gambar dikirim ke Gemini API (tier berbayar; syarat penggunaan data diperiksa) hanya setelah persetujuan sekolah; yang dikirim hanya gambar tanpa data pengguna; syarat penyedia soal penyimpanan dan pelatihan atas data diperiksa sebelum dipilih; pengelolaan data pribadi mengikuti prinsip UU No. 27 Tahun 2022 (konfirmasi dengan pihak hukum sekolah atau yayasan) |
| NFR-06 | Keandalan | Backup basis data dan berkas harian (fitur hosting atau skrip terjadwal ke penyimpanan lain); target RPO 24 jam dan RTO 1 hari kerja (usulan); uji pemulihan berkala |
| NFR-07 | Ketersediaan | Mengikuti SLA hosting; target 99% pada jam kerja sekolah (usulan) |
| NFR-08 | Integritas | Operasi yang mengubah saldo berjalan dalam transaksi database; konkurensi ditangani dengan penguncian baris atau validasi versi |
| NFR-09 | Kegunaan | Skor SUS ≥ 68 pada pilot; tugas "catat pengeluaran dari kuitansi" selesai tanpa pelatihan panjang |
| NFR-10 | Aksesibilitas | Mengacu WCAG 2.1 AA: kontras warna, label form, navigasi keyboard, status dibaca pembaca layar |
| NFR-11 | Kompatibilitas | Chrome, Edge, Safari, dan Firefox dua versi terakhir; Android Chrome dan iOS Safari |
| NFR-12 | Pemeliharaan | Kode mengikuti PSR-12; cakupan uji otomatis untuk logika saldo dan OCR; migrasi basis data berversi; deploy tanpa Node di server; composer.json mengunci config.platform.php ke versi PHP hosting; test suite dijalankan juga pada versi database hosting |
| NFR-13 | Observabilitas | Log terstruktur, pelacakan galat, durasi dan kegagalan OCR |
| NFR-14 | Lokalisasi | Bahasa Indonesia, zona waktu Asia/Jakarta, Rupiah tanpa desimal |

## 9. Strategi Pengujian dan Penerimaan

| Lapisan | Alat (kandidat) | Fokus |
| --- | --- | --- |
| Unit dan fitur backend | Pest terhadap database test MySQL | perhitungan saldo (FR-LED-01 s.d. 05), aturan BR, policy peran |
| Komponen frontend | Vitest + Vue Test Utils | form, reset konfirmasi (FR-OCR-08), format Rupiah |
| End-to-end | verifikasi manual di browser desktop dan mobile (390 px) dengan DemoSeeder; Playwright opsional | alur: login, tambah transaksi, scan, konfirmasi, laporan, tutup periode |
| Evaluasi OCR | skrip evaluasi pada golden set | exact match total dan tanggal, kemiripan nama toko, waktu proses |
| Keamanan | pemindaian dependensi, uji otorisasi per rute | akses lintas peran dan lintas sekolah |
| Penerimaan pengguna | pilot dengan bendahara | SUS, waktu tugas, daftar masalah |

Kriteria rilis MVP: seluruh kebutuhan bertanda M lulus uji; akurasi OCR total dan tanggal mencapai target PRD pada golden set; tidak ada cacat kritis terbuka pada perhitungan saldo.

## Lampiran A. Matriks Hak Akses

| Fungsi | bendahara | pembaca |
| --- | --- | --- |
| Lihat dashboard, buku kas, laporan | ya | ya |
| Tambah, ubah, void transaksi | ya | tidak |
| Pindai kuitansi | ya | tidak |
| Kelola akun pembaca, akun, kategori, sumber dana, template | ya | tidak |
| Tutup atau buka periode | ya | tidak |
| Lihat audit log | ya | ya |

## Lampiran B. Aturan Perhitungan Saldo (dari prototipe)

- Saldo awal periode = jumlah saldo awal akun terpilih + jumlah bertanda semua transaksi sebelum bulan terpilih.
- Saldo akhir = saldo awal periode + total masuk − total keluar pada periode.
- Saldo berjalan pada setiap baris = saldo awal periode + jumlah bertanda transaksi berurutan sampai baris tersebut.
- Pada halaman Kas Masuk atau Kas Keluar, baris lawan jenis disembunyikan tetapi tetap ikut menghitung saldo berjalan.

## Lampiran C. Catatan Kehati-hatian atas Paper Acuan

Saat dibaca untuk dokumen ini, paper acuan memuat beberapa ketidakkonsistenan sehingga angkanya tidak dipakai sebagai target atau jaminan:

- Abstrak menyebut CRNN (character accuracy 97,05%) dan klasifikasi EfficientNet, sedangkan isi paper mendeskripsikan pipeline YOLOv8 + OCR + regex; angka 97,05% di Tabel 2 juga tercatat sebagai hasil penelitian lain (OCR sertifikat tanah, Pratomo dkk. 2022).
- Metrik terbaik dalam isi paper (recall 99,8%, mAP 98,7%, F1 95,5%) adalah metrik deteksi area, bukan akurasi pembacaan teks.
- Skor SUS ditulis 70.069 di abstrak dan 0,91 "Excellent" di kesimpulan.
- Metode pengembangan disebut waterfall di abstrak dan iteratif di isi.
- Uji black-box hanya memakai lima gambar, dan kedua model gagal pada format struk baru.
- Tidak ada evaluasi terpisah untuk klasifikasi kategori pengeluaran.

Yang tetap berguna dari paper: urutan preprocessing, validasi kata kunci, bounding box luas untuk area tabel, dan pasca-pemrosesan regex ke JSON. Kuncinya, ukur akurasi pada kuitansi sekolah sendiri.

## Lampiran D. Pertanyaan Terbuka Teknis

- T1. Spesifikasi shared hosting: versi PHP dan MySQL atau MariaDB, akses SSH dan Composer, interval cron minimum, `upload_max_filesize`, `memory_limit`, `max_execution_time`, kuota disk, dan ekstensi PHP yang tersedia (gd atau imagick, intl, zip, mbstring).
- T2. Persetujuan sekolah atau yayasan atas pengiriman gambar kuitansi ke Gemini API; selama belum ada, sakelar OCR dinonaktifkan.
- T3. Lokasi penyimpanan berkas dan data, serta wilayah pemrosesan API.
- T4. Anggaran bulanan API OCR dan kepastian nama model yang dipakai (nama model Gemini dapat berganti).
- T5. Domain dan sertifikat HTTPS sudah tersedia atau belum.
- T6. Apakah hosting menyediakan backup otomatis dan di mana salinannya disimpan.
- T7. Interval cron minimum hosting: bila lebih dari 1 menit, OCR dijalankan langsung (sinkron) dengan indikator proses.

## Lampiran E. Milestone Implementasi

| Milestone | Isi | Selesai bila |
| --- | --- | --- |
| M1 Fondasi | Scaffold starter kit Laravel Vue; konfigurasi (zona waktu, locale, antrean database, disk privat, `config/ocr.php`); 13 migrasi dan seeder; login, policy, CRUD master data dan pengaturan; layout responsif dan utilitas format id-ID | uji auth, otorisasi, dan master data lulus; build Vite bersih |
| M2 Transaksi dan buku kas | `LedgerService`, `TransactionService`, `AttachmentService`; form transaksi, void, detail; buku kas, kas masuk dan keluar, dashboard | uji saldo dan aturan BR lulus; angka dashboard sama dengan buku kas |
| M3 Laporan dan kontrol | Template laporan; laporan web, cetak, PDF, Excel; tutup dan buka periode; halaman audit log | angka web, PDF, dan Excel identik; periode tertutup menolak perubahan |
| M4 Pindai kuitansi | `OcrProvider` dan tiga implementasinya; job OCR; pembersihan draf; UI pindai multi-foto dan verifikasi; `ocr:evaluate` | alur scan sampai konfirmasi lulus uji; reset centang teruji; evaluasi akurasi berjalan di golden set |
| M5 Deploy dan pilot | Struktur folder di shared hosting (aplikasi di luar folder publik), cron, backup, uji pada versi PHP dan database hosting; pilot dengan bendahara; panduan pengguna | pilot selesai, daftar masalah ditutup, dokumentasi lengkap |

Setiap milestone berhenti di akhir: jalankan uji, commit, dan tinjau sebelum lanjut.

## Lampiran F. Dokumentasi Proyek yang Wajib Ada di Repositori

Semua berkas berada di folder `docs/` dan diperbarui bersamaan dengan kode, bukan di akhir proyek. Diagram memakai Mermaid.

| Berkas | Isi | Dibuat pada |
| --- | --- | --- |
| `docs/README.md` | indeks dokumentasi dan cara membacanya | M1 |
| `docs/artifacts/PRD.md`, `docs/artifacts/SRS.md` | sumber kebenaran kebutuhan; perubahan mengikuti nomor versi | sudah ada, diperbarui tiap perubahan keputusan |
| `docs/architecture.md` | arsitektur, lapisan layanan, alur scan, diagram komponen dan urutan | M1, diperbarui tiap milestone |
| `docs/database.md` | ERD (Mermaid), kamus data per tabel dan kolom, indeks, aturan integritas | M1, diperbarui bila skema berubah |
| `docs/business-rules.md` | tiap BR-xx beserta lokasi kode dan uji yang menegakkannya | M2 |
| `docs/traceability.md` | matriks FR dan NFR ke kode, uji, dan status | M2, diperbarui tiap milestone |
| `docs/ocr.md` | provider, prompt dan skema JSON, ambang keyakinan, cara memakai `ocr:evaluate`, prosedur golden set, hasil evaluasi | M4 |
| `docs/testing.md` | strategi uji, cara menjalankan, seeder demo, skenario uji manual | M2, diperbarui tiap milestone |
| `docs/deployment.md` | persyaratan hosting, struktur folder, `.env`, cron, build aset, migrasi tanpa SSH, rollback | M5 |
| `docs/runbook.md` | operasional: backup dan pemulihan, tutup periode, penanganan OCR gagal, pergantian bendahara | M5 |
| `docs/user-guide.md` | panduan bendahara dan pembaca dalam bahasa Indonesia, dengan tangkapan layar | M5 |
| `docs/adr/NNN-*.md` | catatan keputusan arsitektur: satu sekolah, Gemini sebagai penyedia OCR, antrean database, DomPDF, nominal BIGINT | saat keputusan diambil |
| `CHANGELOG.md` | perubahan per versi | tiap milestone |
