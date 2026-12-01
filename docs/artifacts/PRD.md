# PRD — Buku Kas Sekolah dengan Pemindaian Kuitansi OCR

Versi 0.3 (draf) · 25 Desember 2026 · Penyusun: Haidar · Status: menunggu validasi stakeholder

## 1. Ringkasan Eksekutif

Buku Kas Sekolah adalah aplikasi web untuk mencatat penerimaan dan pengeluaran kas sekolah, menjaga saldo per akun (rekening sekolah dan kas tunai), menyimpan bukti transaksi, dan menghasilkan laporan bulanan yang siap diperiksa. Pembeda utamanya adalah fitur **pindai kuitansi**: foto kuitansi diubah menjadi draf pengeluaran yang **wajib diperiksa bendahara** sebelum masuk buku kas (human-in-the-loop).

Dokumen ini diturunkan dari dua sumber: (1) prototipe HTML "Buku Kas Sekolah" (demo Sekolah Muhammadiyah, data simulasi periode November 2026), dan (2) studi acuan OCR struk pada Jurnal JTIK 10(2), April 2026. Tech stack: Laravel (PHP), Vue + Inertia, MySQL. Pasangan dokumen ini adalah SRS (spesifikasi teknis).

> Catatan: seluruh target angka di dokumen ini adalah **hipotesis awal** yang harus divalidasi lewat wawancara dan pilot di sekolah. Keputusan dari tanya-jawab 16 Desember 2026 dan sesi perencanaan implementasi sudah dimasukkan; pertanyaan yang tersisa ada di Bagian 12.

## 2. Latar Belakang dan Masalah

Hipotesis masalah (perlu dikonfirmasi lewat wawancara bendahara):

- Pencatatan kas masih manual (buku tulis atau Excel), sehingga rawan salah hitung dan saldo berjalan sulit ditelusuri.
- Kuitansi dan nota fisik tersebar, mudah hilang, dan sulit dicocokkan dengan catatan saat pemeriksaan.
- Laporan bulanan disusun ulang setiap bulan secara manual.
- Mengetik ulang data kuitansi (tanggal, toko, nominal) memakan waktu dan rawan salah ketik.

Prototipe saat ini membuktikan alur dasar (dashboard, kas masuk/keluar, buku kas, laporan bulanan, pindai kuitansi), tetapi masih berupa simulasi: tanpa login, tanpa penyimpanan permanen, kategori berupa teks bebas, dan OCR belum nyata (hanya kuitansi contoh dan isi manual untuk foto unggahan).

## 3. Tujuan dan Non-Tujuan

**Tujuan**

- G1. Pencatatan transaksi yang cepat dan akurat.
- G2. Saldo awal, saldo berjalan, dan saldo akhir dihitung otomatis dan konsisten per akun dan per periode.
- G3. Setiap transaksi dapat ditelusuri ke bukti dan ke pelakunya (audit trail).
- G4. OCR mengurangi pengetikan ulang tanpa mengorbankan ketelitian.
- G5. Laporan bulanan siap cetak, PDF, dan Excel dalam hitungan menit.

**Non-tujuan (di luar cakupan awal)**

- Bukan sistem akuntansi double-entry lengkap (neraca, jurnal umum).
- Bukan modul penggajian atau pembayaran SPP online.
- Bukan aplikasi native; cukup web responsif.
- Klasifikasi kategori berbasis machine learning tidak masuk MVP (cukup aturan kata kunci pada Fase 2).

* Tanpa alur persetujuan: bendahara adalah satu-satunya penginput.
* Hanya untuk satu sekolah; tidak ada multi-sekolah (tenant).

- Tidak ada saldo berjalan terpisah per sumber dana; sumber dana adalah label transaksi dan dasar rekap arus masuk dan keluar.
- Penerimaan SPP dicatat agregat (per hari) sebagai kas masuk biasa, bukan per siswa.

## 4. Metrik Keberhasilan (usulan)

| Metrik | Target awal | Cara ukur |
| --- | --- | --- |
| Waktu input satu pengeluaran dengan scan dibanding manual | turun ≥ 50% | uji waktu bendahara pada 20 kuitansi |
| Akurasi OCR field total (exact match) | ≥ 85% pada kuitansi cetak sebelum fitur dibuka luas; kuitansi tulis tangan dilaporkan terpisah tanpa ambang rilis | golden set kuitansi sekolah sendiri, minimal 100 lembar lintas jenis (struk, tulis tangan, nota cetak, bukti transfer); mulai dari kuitansi lama yang sudah ada, karena volume 20–100 transaksi per bulan terlalu lambat untuk mengumpulkannya |
| Akurasi OCR field tanggal | ≥ 85% | golden set yang sama |
| Waktu proses OCR per gambar (p95) | ≤ 2 menit | log `processing_ms` |
| Pengeluaran yang punya bukti terlampir | ≥ 90% | laporan sistem |
| Waktu menyusun laporan bulanan | < 5 menit | uji dengan bendahara |
| Skor SUS | ≥ 68 | kuesioner SUS pada pilot |
| Selisih saldo buku vs rekening koran | nol pada rekonsiliasi bulanan | pemeriksaan bulanan |

Target akurasi OCR sengaja **tidak** diambil dari angka di paper acuan (lihat catatan di SRS Lampiran C), karena hasilnya diukur pada dataset dan jenis dokumen yang berbeda.

## 5. Persona dan Peran

| Peran sistem | Siapa | Kebutuhan utama |
| --- | --- | --- |
| bendahara | Bendahara sekolah (utama dan cadangan; boleh lebih dari satu akun) | input cepat, pindai kuitansi, buku kas, laporan, master data, pengaturan, tutup periode |
| pembaca (opsional) | Kepala sekolah, pengawas, atau yayasan | melihat dashboard, buku kas, laporan, dan audit log; tanpa hak mengubah |

## 6. Ruang Lingkup dan Fase

| Fase | Isi |
| --- | --- |
| **MVP (Fase 1)** | Login (bendahara utama dan cadangan, akun pembaca opsional; tanpa registrasi publik); master akun, kategori, sumber dana, profil sekolah, dan pengaturan (ambang bukti, kebijakan kas negatif, retensi draf scan); kas masuk dan keluar (ubah, void) dengan sumber dana wajib; unggah bukti privat; buku kas dengan saldo berjalan; dashboard; laporan bulanan multi-template (cetak, PDF, Excel) dengan rekap per kategori, akun, dan sumber dana; pindai kuitansi OCR memakai Gemini API (1 sampai 5 foto per scan, wajib diverifikasi bendahara, sakelar matikan OCR); deteksi duplikat; tutup dan buka periode; audit log; dokumentasi proyek lengkap |
| **Fase 2** | OCR item rinci dan pajak; saran kategori berbasis kata kunci; transfer antar akun; anggaran vs realisasi; notifikasi; template laporan tambahan (misalnya format BOS bila contohnya sudah ada) |
| **Fase 3** | Rekonsiliasi rekening koran; integrasi pembayaran SPP; PWA; penyedia OCR kedua atau model kustom bila volume dan anggaran membenarkan |

## 7. Prinsip Produk

1. **OCR menyarankan, manusia memutuskan.** Draf hasil OCR tidak mengubah saldo sampai dikonfirmasi.
2. **Angka tidak boleh berubah diam-diam.** Perubahan tercatat; transaksi tidak dihapus permanen.
3. **Mobile-first untuk pengambilan foto**, desktop-first untuk laporan.
4. **Bahasa Indonesia**, format Rupiah tanpa desimal, tanggal lokal, zona WIB.
5. **Sederhana untuk pengguna non-teknis**: sedikit klik, istilah akuntansi seperlunya.

## 8. User Stories dan Kriteria Penerimaan

### E1. Akses dan peran

| ID | Cerita | Kriteria penerimaan |
| --- | --- | --- |
| US-01 | Sebagai pengguna, saya ingin login agar data sekolah aman | login email dan kata sandi; percobaan gagal dibatasi; sesi berakhir otomatis |
| US-02 | Sebagai bendahara, saya ingin mengelola akun bendahara cadangan dan akun pembaca | tambah dan nonaktifkan akun bendahara cadangan dan pembaca (hanya lihat); tidak bisa menonaktifkan diri sendiri atau bendahara aktif terakhir; pengguna nonaktif tidak bisa login; registrasi publik dimatikan |

### E2. Transaksi

| ID | Cerita | Kriteria penerimaan |
| --- | --- | --- |
| US-03 | Sebagai bendahara, saya mencatat kas masuk | field: tanggal, akun, kategori, sumber dana, nominal, keterangan; nominal bilangan bulat Rupiah > 0 |
| US-04 | Sebagai bendahara, saya mencatat kas keluar | sama dengan US-03 plus nama penerima atau toko; bukti wajib jika nominal ≥ ambang yang dapat diatur (bawaan Rp100.000; 0 = nonaktif); saldo Kas Tunai yang menjadi negatif memunculkan peringatan dan konfirmasi (dapat diatur menjadi blokir) |
| US-05 | Sebagai bendahara, saya mengubah transaksi yang salah | hanya pada periode terbuka; perubahan tercatat di audit log |
| US-06 | Sebagai bendahara, saya membatalkan transaksi | wajib isi alasan; transaksi tetap tampil dengan status batal dan tidak dihitung ke saldo |
| US-07 | Sebagai bendahara, saya melampirkan bukti | gambar atau PDF; batas ukuran dan tipe divalidasi; dapat diunduh dari detail transaksi |

### E3. Buku kas dan dashboard

| ID | Cerita | Kriteria penerimaan |
| --- | --- | --- |
| US-08 | Sebagai pembaca (misalnya kepala sekolah), saya melihat ringkasan periode | kartu saldo akhir, saldo awal, kas masuk, kas keluar; grafik arus kas |
| US-09 | Sebagai bendahara, saya melihat buku kas | urut tanggal lalu ID; saldo berjalan; baris saldo awal dan total periode |
| US-10 | Sebagai pengguna, saya menyaring per bulan dan akun | saldo awal periode = saldo awal akun + semua transaksi sebelum periode |

### E4. Pindai kuitansi (OCR)

| ID | Cerita | Kriteria penerimaan |
| --- | --- | --- |
| US-11 | Sebagai bendahara, saya memotret atau mengunggah kuitansi | dari kamera atau galeri; pratinjau gambar; batas ukuran jelas |
| US-12 | Saya melihat draf hasil baca | field tanggal, total, toko terisi; field berkeyakinan rendah disorot; banner "perlu diperiksa" |
| US-13 | Saya mengoreksi dan mengonfirmasi | mengubah field apa pun mereset centang konfirmasi; simpan hanya aktif setelah centang |
| US-14 | Jika OCR gagal, saya tetap bisa lanjut | pesan jelas; form manual terbuka dengan foto tetap terlihat |
| US-15 | Saya diperingatkan bila kuitansi kemungkinan duplikat | peringatan jika file sama (hash) atau kombinasi toko, tanggal, dan total sama; pengguna boleh tetap menyimpan |
| US-20 | Saya memotret atau mengunggah kuitansi/nota yang panjang, sesi potret bisa dilakukan secara sambungan | dari kamera; pratinjau gambar; batas ukuran jelas; tidak ada info item yang terduplikasi; simpan setelah dikoreksi serta dibandingkan secara langsung dengan nota/kuitansi fisik |

### E5. Laporan

| ID | Cerita | Kriteria penerimaan |
| --- | --- | --- |
| US-16 | Sebagai bendahara, saya membuat laporan bulanan | isi: kop sekolah, periode, saldo awal, rincian, total, saldo akhir, rekap per kategori, per akun, dan per sumber dana, kolom tanda tangan; memakai template laporan yang dapat dipilih |
| US-17 | Saya mengekspor laporan | cetak, PDF, dan Excel; angka sama persis dengan tampilan layar |

### E6. Kontrol

| ID | Cerita | Kriteria penerimaan |
| --- | --- | --- |
| US-18 | Sebagai bendahara, saya menutup periode | setelah ditutup, transaksi periode itu tidak bisa diubah; buka kembali butuh alasan dan tercatat |
| US-19 | Sebagai pembaca atau bendahara, saya melihat jejak perubahan | log: siapa, kapan, apa yang berubah (nilai lama dan baru) |

## 9. Spesifikasi Fitur

### 9.1 Dashboard

Empat kartu (saldo akhir, saldo awal, kas masuk, kas keluar), grafik batang penerimaan vs pengeluaran, daftar transaksi periode, filter bulan dan akun, serta tombol cepat "Pindai kuitansi" dan "Tambah transaksi" (sesuai prototipe).

### 9.2 Form transaksi

Jenis (penerimaan atau pengeluaran), tanggal, akun, nominal, kategori (pilihan dari master, bukan teks bebas), sumber dana (pilihan dari master, misalnya BOS, SPP, donasi, komite), keterangan, bukti. Pada prototipe kategori adalah teks bebas; di produk kategori menjadi master data agar laporan rekap konsisten.

### 9.3 Alur pindai kuitansi

1. Bendahara memilih "Pindai kuitansi" (dari dashboard atau dari form transaksi).
2. Mengambil satu atau beberapa foto (kuitansi panjang boleh difoto bertahap) atau memilih berkas gambar.
3. Sistem mengunggah, lalu memproses di latar belakang dengan indikator status.
4. Draf muncul: tanggal, total, nama toko, usulan kategori (Fase 2), akun pembayaran, keterangan.
5. Field berkeyakinan rendah disorot; banner kuning "perlu diperiksa".
6. Bendahara mengoreksi; setiap perubahan mereset centang konfirmasi.
7. Bendahara mencentang "Saya sudah mencocokkan draf dengan bukti" lalu menyimpan: transaksi menjadi aktif dan foto menjadi lampiran.
8. Jika gagal baca atau dibatalkan: tidak ada transaksi terbentuk; foto dapat dipakai pada form manual.

### 9.4 Laporan bulanan

Satu halaman laporan per bulan, per akun atau gabungan, dengan baris saldo awal periode, daftar transaksi, total masuk dan keluar, saldo akhir, rekap per kategori, daftar nomor bukti, dan blok tanda tangan bendahara serta kepala sekolah. Karena belum ada format resmi, sistem menyediakan template standar (kop, saldo awal, rincian, rekap per kategori, akun, dan sumber dana, tanda tangan) yang isinya dapat diatur; format baru, misalnya laporan BOS, ditambahkan sebagai template lain saat contohnya tersedia. Rekap per sumber dana menampilkan arus masuk dan keluar periode, tanpa saldo berjalan terpisah per sumber dana.

### 9.5 Kontrol periode dan audit

Tutup periode per bulan oleh bendahara; log audit tidak dapat diubah oleh pengguna biasa.

## 10. Asumsi, Risiko, dan Dependensi

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Akurasi OCR rendah pada kuitansi tulis tangan, kusut, atau berstempel | draf salah | verifikasi wajib, sorotan field ragu (keyakinan di bawah 0,75), fallback manual |
| Jenis kuitansi di lapangan belum diketahui (semua jenis mungkin muncul) | hasil OCR tidak sesuai harapan | kumpulkan minimal 100 sampel lintas jenis dan ukur dengan perintah evaluasi sebelum fitur dibuka luas |
| Sekolah atau yayasan belum menyetujui pengiriman gambar kuitansi ke Gemini API | fitur pindai tidak bisa dipakai | minta persetujuan tertulis; kirim hanya gambar tanpa identitas pengguna; sakelar untuk menonaktifkan OCR (unggah foto dan isi manual tetap berfungsi) |
| Syarat penggunaan data pada tier gratis API dapat berbeda dari tier berbayar | gambar kuitansi dipakai di luar maksud | pakai tier berbayar dan periksa syarat terbaru sebelum produksi |
| Model atau kebijakan API Gemini berubah (model dihentikan, tarif berubah) | OCR berhenti atau biaya naik | nama model disimpan di konfigurasi; antarmuka OcrProvider memungkinkan ganti penyedia |
| Versi PHP lokal (8.4) berbeda dari hosting | deploy gagal | kunci versi PHP target di composer.json setelah spesifikasi hosting diketahui; uji di versi PHP dan database hosting |
| Shared hosting membatasi proses latar belakang, memori, dan ukuran unggah | OCR dan ekspor gagal atau lambat | antrean lewat cron (atau proses langsung bila interval cron panjang), pembuat PDF murni PHP, kompres foto di klien, cek spesifikasi hosting sebelum desain final |
| Bukti performa dari paper acuan terbatas (uji black-box hanya 5 gambar, gagal pada format struk baru) | ekspektasi terlalu tinggi | ukur pada golden set sekolah sendiri sebelum rilis luas |
| Data keuangan sensitif | kebocoran atau penyalahgunaan | akses berbasis peran, bukti disimpan privat, backup terenkripsi, registrasi publik dimatikan |
| Bendahara kurang familiar dengan aplikasi | adopsi rendah | UI sederhana, panduan pengguna, pendampingan pilot |
| Format laporan resmi (misalnya pelaporan dana BOS) belum diketahui | laporan perlu dirombak | multi-template; format resmi ditambahkan sebagai template tambahan |

Dependensi: spesifikasi shared hosting (versi PHP, SSH, cron, batas unggah dan memori), persetujuan sekolah atas pengiriman gambar ke layanan Gemini API, kumpulan kuitansi nyata untuk golden set, data saldo awal tiap akun, daftar sumber dana, dan contoh laporan bila nanti tersedia.

## 11. Rencana Rilis (estimasi kasar, satu developer)

| Tahap | Isi | Estimasi |
| --- | --- | --- |
| M0 | Verifikasi spesifikasi hosting dan keputusan OCR cloud, kumpulkan sampel kuitansi lintas jenis, susun template laporan standar | 1 minggu |
| M1 | Fondasi: skema DB, auth, peran, master data | 1–2 minggu |
| M2 | Transaksi, bukti, buku kas, dashboard | 2–3 minggu |
| M3 | Laporan, tutup periode, audit log | 2 minggu |
| M4 | Pindai kuitansi OCR (Gemini API), perintah evaluasi akurasi dari data koreksi, dan evaluasi golden set | 3–4 minggu |
| M5 | Deploy ke hosting (struktur folder, cron, backup), pilot di sekolah, perbaikan, rilis | 2–4 minggu |

## 12. Pertanyaan Terbuka

Keputusan yang sudah diambil: untuk satu sekolah; tanpa alur persetujuan; multi-bendahara (utama dan cadangan) ditambah akun pembaca; sumber dana wajib di setiap transaksi dan hanya menjadi dasar rekap arus (tanpa saldo berjalan per sumber dana); ambang bukti wajib bawaan Rp100.000 (dapat diatur, 0 menonaktifkan); saldo Kas Tunai negatif bawaan peringatan dengan konfirmasi (dapat diatur menjadi blokir); penerimaan SPP dicatat agregat per hari; multi-template laporan karena belum ada format resmi; penyedia OCR Gemini API di balik antarmuka OcrProvider dengan sakelar matikan OCR; UI baru mobile-first untuk pindai dan desktop-first untuk laporan; tanpa impor data lama; hosting kemungkinan shared hosting.

1. Apa spesifikasi shared hosting-nya: versi PHP dan MySQL atau MariaDB, akses SSH dan Composer, interval cron minimum, batas unggah, memori, dan kuota disk? Ini mengunci versi PHP, cara deploy, dan apakah OCR berjalan lewat antrean atau langsung.
2. Apakah sekolah atau yayasan mengizinkan gambar kuitansi dikirim ke Gemini API (dengan tier berbayar)? Selama belum jelas, OCR dikirim dalam kondisi sakelar nonaktif dan semua alur tetap bisa manual.
3. Berapa saldo awal tiap akun dan sejak tanggal berapa pencatatan dimulai?
4. Apakah ada kebutuhan kepatuhan khusus (kebijakan yayasan, audit rutin) yang memengaruhi retensi data dan audit log?
5. Berapa anggaran bulanan yang disiapkan untuk biaya API OCR (volume paling banyak sekitar 100 scan per bulan)?
