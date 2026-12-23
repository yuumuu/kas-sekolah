# Strategi & Panduan Pengujian — Buku Kas Sekolah

Status: **Fase 2 — F2-M3 Lengkap** (diperbarui setiap milestone; M5 ditunda sementara).

## 1. Lapisan Pengujian Otomatis

| Lapisan | Alat | Lokasi | Database / Environment |
| --- | --- | --- | --- |
| Backend Feature & Integration | **Pest 4** (PHPUnit 12) | `tests/Feature/` | MySQL `kas_sekolah_test`, `QUEUE_CONNECTION=sync`, `OCR_DRIVER=fake` |
| Frontend Unit | **Vitest** + Vue Test Utils | `resources/js/**/__tests__/*.test.ts` | `jsdom` |
| Tipe TypeScript | **vue-tsc** | `tsconfig.json` | `--noEmit` |
| Gaya Kode PHP | **Laravel Pint** | `vendor/bin/pint --dirty --format agent` | PSR-12 / konvensi Laravel |
| Build Aset | **Vite 6** | `npm run build` | Manifest produksi |

## 2. Perintah Pengujian

```powershell
# Jalankan seluruh tes backend (Pest)
php artisan test

# Jalankan satu file tes tertentu
php artisan test tests/Feature/Ledger/LedgerServiceTest.php

# Jalankan tes frontend (Vitest)
npm run test

# Periksa tipe TypeScript
npx vue-tsc --noEmit

# Rapikan format kode PHP yang berubah
vendor/bin/pint --dirty --format agent

# Build aset produksi Vite
npm run build
```

## 3. Data Contoh (`DemoSeeder`)

`DatabaseSeeder` bersifat **aman produksi** (`ocr_enabled = false`, tanpa transaksi contoh). Untuk pengembangan dan pengujian manual di browser, jalankan `DemoSeeder`:

```powershell
php artisan migrate:fresh --seed --seeder=DemoSeeder
```

Isi `DemoSeeder`:
- 3 akun login bawaan (`password`):
  - `bendahara@sekolah.sch.id` (`bendahara`)
  - `bendahara2@sekolah.sch.id` (`bendahara`)
  - `pembaca@sekolah.sch.id` (`pembaca`)
- Saldo awal: `Rekening Sekolah` Rp15.000.000, `Kas Tunai` Rp2.500.000.
- 16 transaksi realistis lintas bulan lalu dan bulan ini (termasuk 2 transaksi di tanggal sama, SPP agregat harian `BR-14`, 1 transaksi `void`, serta file bukti PNG privat untuk pengeluaran ≥ Rp100.000).
- `app_settings.ocr_enabled = true` (khusus demo/pengembangan lokal).

## 4. Skenario Uji Manual M2 (Desktop & Mobile `390px`)

1. **Login & Peran**: Login sebagai `pembaca@sekolah.sch.id` → pastikan tombol `+ Tambah Transaksi` tidak muncul, menu `Pengaturan` tersembunyi, namun `/dashboard`, `/buku-kas`, `/kas-masuk`, `/kas-keluar`, `/transactions/{id}`, dan unduh bukti `/attachments/{id}` dapat diakses.
2. **Konsistensi Dashboard vs Buku Kas**: Catat 4 angka KPI di `/dashboard` untuk bulan berjalan (Semua Akun & per akun), lalu bandingkan dengan footer dan baris Saldo Awal di `/buku-kas`. Angka harus **identik**.
3. **Lampiran B (Kas Masuk / Kas Keluar)**: Buka `/kas-masuk` dan `/kas-keluar`; pastikan saldo berjalan di baris transaksi tetap memperhitungkan transaksi lawan jenis.
4. **Bukti Wajib (`BR-13`)**: Sebagai bendahara, coba simpan Kas Keluar Rp100.000 tanpa lampiran → sistem menolak dan menampilkan badge *"Bukti Wajib"*. Lampirkan gambar/PDF → berhasil.
5. **Peringatan Duplikat (`FR-TRX-07`)**: Input ulang transaksi dengan tanggal, nominal, dan penerima yang sama → modal peringatan kuning muncul, namun tombol **"Tetap Simpan"** tetap berhasil menyimpan.
6. **Kas Tunai Negatif (`BR-06`)**: Catat pengeluaran Kas Tunai melebihi saldo → modal peringatan muncul dan meminta konfirmasi; setelah dikonfirmasi berhasil tersimpan.
7. **Ubah & Void (`FR-TRX-03`, `FR-TRX-04`, `FR-LED-06`)**: Buka detail transaksi → ubah keterangan & nominal → pastikan `Nilai Lama` dan `Nilai Baru` muncul di Riwayat Perubahan. Lalu lakukan Void dengan alasan → baris tampil dicoret di Buku Kas dengan saldo berjalan `—`.
8. **Responsivitas Mobile (`390px`)**: Buka drawer navigasi, pastikan tombol sentuh nyaman (`≥ 44px`), tabel Buku Kas dapat digulir horizontal tanpa memotong layout halaman.

## 5. Skenario Uji Manual M3

1. **Laporan Bulanan & Multi-Template**: Buka `/laporan/bulanan`, bandingkan 4 angka ringkasan dengan `/buku-kas` pada periode & akun yang sama. Ganti preset template di dropdown → judul dan bagian yang tampil berubah, namun angka tetap **identik** (`BR-11`).
2. **Cetak Browser**: Aktifkan Dark Mode di app shell, lalu klik **Cetak** → pratinjau cetak harus otomatis kembali ke **Light Mode** dengan sidebar/toolbar tersembunyi (`FR-RPT-04`).
3. **Unduh PDF & Excel**: Unduh PDF (`laporan-kas-*.pdf`) dan Excel (`laporan-kas-*.xlsx`). Buka Excel dan pastikan sheet `Ringkasan`, `Rincian Transaksi`, dan `Daftar Bukti` memiliki nominal numerik asli berformat Rupiah yang sama persis dengan web.
4. **Template Laporan**: Buka `/pengaturan/template` sebagai bendahara, tambah & duplikasi template, coba hapus template default (harus ditolak), lalu pindahkan default ke template lain.
5. **Tutup & Buka Periode**: Buka `/pengaturan/periode`, tutup satu periode, coba tambah transaksi di periode tersebut (harus ditolak `BR-04`). Buka kembali periode tanpa alasan (harus ditolak), lalu isi alasan dan pastikan muncul di `/audit-log`.
6. **Audit Log Terfilter**: Login sebagai `pembaca`, buka `/audit-log`, filter berdasarkan pelaku/aksi/rentang tanggal, lalu klik **Lihat Detail** untuk memverifikasi `Nilai Lama` dan `Nilai Baru`.

## 6. Skenario Uji Manual M4 (Pindai Kuitansi OCR)

1. **Unggah Multi-Foto & Kompresi Klien (`FR-OCR-01`, `FR-OCR-02`)**: Login sebagai bendahara, buka `/scans/create` (desktop & mobile `390px`), tambahkan 2–3 foto kuitansi bertahap (kamera atau galeri), pastikan ukuran foto diperkecil dan urutan bisa digeser kiri/kanan.
2. **Mode Antrean vs Sinkron (`FR-OCR-03`)**: Dengan `OCR_EXECUTION_MODE=queue`, unggah foto lalu jalankan `php artisan queue:work --stop-when-empty`; halaman `/scans/{id}` harus otomatis berpindah dari *Memproses* ke layar verifikasi via *polling*.
3. **Mode Manual (`FR-OCR-15`)**: Matikan sakelar **Aktifkan OCR** di `/pengaturan/umum`, unggah foto → pastikan langsung masuk layar verifikasi manual tanpa memanggil API eksternal dan tetap bisa disimpan sebagai transaksi.
4. **Reset Centang Verifikasi (`FR-OCR-08`)**: Di layar verifikasi `/scans/{id}`, centang kotak konfirmasi → tombol **Simpan ke Buku Kas** aktif. Ubah salah satu field (tanggal/nominal/toko/keterangan/jenis kuitansi) → centang otomatis tereset dan tombol kembali nonaktif.
5. **Konfirmasi Atomik & Deteksi Duplikat (`FR-OCR-09`, `FR-TRX-07`)**: Simpan draf → pastikan dialihkan ke detail transaksi bersumber `ocr` dengan semua foto terlampir dan saldo Buku Kas berubah. Unggah foto identik kembali → peringatan duplikat hash SHA-256 harus muncul.
6. **Perintah CLI (`FR-OCR-14`, `FR-OCR-17`)**: Jalankan `php artisan ocr:prune-drafts --dry-run` dan `php artisan ocr:evaluate --csv=storage/app/ocr-eval.csv` untuk memeriksa keluaran ringkasan terminal dan berkas CSV.

## 7. Skenario Uji Manual F2-M1 (Transfer Antar Akun & Filter Lanjutan)

1. **Transfer Antar Akun (`FR-TRX-08`)**: Login sebagai bendahara, klik **Transfer Antar Akun** di Buku Kas (`/transfers/create`), pindahkan Rp500.000 dari `Rekening Sekolah` ke `Kas Tunai` dengan sumber dana `BOS`. Pastikan:
   - Di `/buku-kas` (Semua Akun), kedua baris tampil dengan badge **Transfer** dan catatan *(netral di total gabungan)*; total Masuk/Keluar dan Saldo Akhir gabungan **tidak berubah**.
   - Saat filter akun diubah ke `Rekening Sekolah`, saldo berkurang Rp500.000; saat diubah ke `Kas Tunai`, saldo bertambah Rp500.000.
2. **Larangan Edit Satu Sisi & Void Kedua Sisi**: Buka salah satu sisi transfer → tombol **Ubah Transaksi** tidak tampil, tampil banner tautan ke transaksi pasangan. Lakukan **Void** dengan alasan → kedua sisi otomatis berstatus `BATAL` dan saldo kedua akun kembali seperti semula.
3. **Pencarian & Filter Lanjutan (`FR-LED-07`)**: Di `/buku-kas`, coba kata kunci toko/no. bukti/`#ID`, buka panel **Filter Lanjutan**, filter berdasarkan kategori, sumber dana, status (`Void`), rentang nominal, atau **Hanya Transfer**. Pastikan chip filter bisa dihapus satu per satu, filter terbawa saat pindah tab **Kas Masuk / Kas Keluar**, dan kolom **Saldo Berjalan** tetap akurat.

## 8. Skenario Uji Manual F2-M2 (Item/Pajak/Diskon OCR & Saran Kategori)

1. **Kata Kunci Kategori (`FR-OCR-13`)**: Login sebagai bendahara, buka `/pengaturan/kategori`, ubah salah satu kategori pengeluaran, pastikan kata kunci tersimpan rapi (huruf kecil, unik, dipisah koma) dan tampil di kolom **Kata Kunci OCR**.
2. **Rincian Item, Diskon & Pajak (`FR-OCR-12`)**: Dengan `OCR_DRIVER=fake`, unggah foto bernama `nota_pajak.png` di `/scans/create`. Di `/scans/{id}`, pastikan tabel item (`Mouse Wireless`, `Kabel HDMI 2m`), subtotal `Rp200.000`, diskon `-Rp10.000`, pajak `+Rp20.900`, dan total hitungan `Rp210.900` tampil rapi.
3. **Isi Keterangan & Reset Centang (`FR-OCR-08`)**: Centang konfirmasi → klik **Isi Keterangan dari Item** → pastikan uraian terisi ringkas dan centang konfirmasi otomatis tereset.
4. **Saran Kategori & Reset Centang (`FR-OCR-13`, `FR-OCR-08`)**: Unggah `nota_atk.png` → pastikan banner saran kategori menyoroti **ATK & Perlengkapan** dengan kata kunci cocok dan sudah terpilih. Centang konfirmasi → klik tombol saran alternatif atau ubah toko ke `Warung Bu Sari` → pastikan saran berubah secara *live* dan centang tereset saat kategori dipilih.
5. **Rincian di Detail Transaksi**: Konfirmasi scan menjadi transaksi → buka `/transactions/{id}` dan pastikan kartu baca-saja **Rincian Item Kuitansi (OCR — FR-OCR-12)** tampil sebelum lampiran bukti.

## 9. Skenario Uji Manual F2-M3 (Anggaran vs Realisasi & Notifikasi *In-App*)

1. **Anggaran Bulanan & Tahunan (`/anggaran`)**: Login sebagai bendahara, atur anggaran bulanan dan tahunan pada kategori `ATK & Perlengkapan`. Pastikan 4 KPI (`Total Anggaran`, `Realisasi`, `Sisa Anggaran`, `Serapan Total`), `<UiProgress>`, dan status (`Aman` / `Mendekati Batas` / `Melebihi Anggaran`) tampil akurat dan tidak menghitung transaksi `void` maupun `transfer`.
2. **Kategori Tanpa Anggaran**: Catat pengeluaran pada kategori yang belum diberi pagu → pastikan muncul di kartu **Pengeluaran Tanpa Anggaran** dengan tombol cepat **Buat Anggaran**.
3. **Notifikasi Ambang Anggaran & Lonceng Header**: Tambahkan pengeluaran hingga serapan mencapai ≥ 80% lalu ≥ 100% → pastikan badge merah pada ikon lonceng di top header bertambah tanpa duplikat, klik popover lonceng untuk membuka `/anggaran` atau `/notifikasi`, dan coba tombol **Tandai Semua Dibaca**.
4. **Notifikasi Tutup Periode & OCR**: Tutup/buka periode di `/pengaturan/periode` atau proses scan OCR → pastikan notifikasi terkait muncul di lonceng dan `/notifikasi`.
5. **Akses Pembaca**: Login sebagai `pembaca` → pastikan dapat melihat `/anggaran` & `/notifikasi`, tetapi tombol **Atur Anggaran / Ubah / Hapus** tidak muncul.
