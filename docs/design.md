# Sistem Desain — Buku Kas Sekolah

Versi 1.0 · 25 Desember 2026 · Pasangan dokumen: [PRD.md](artifacts/PRD.md), [SRS.md](artifacts/SRS.md), [ADR-006](adr/006-design-system-dan-ikonografi.md)

Pratinjau visual interaktif tersedia di [design-mockup.html](design-mockup.html) (buka langsung di browser, tanpa server).

---

## 1. Prinsip Desain & Aksesibilitas

Seluruh antarmuka diturunkan dari karakter pengguna utama (bendahara sekolah non-teknis, sering memotret kuitansi lewat ponsel Android) dan kebutuhan keterbacaan laporan keuangan (`NFR-09`, `NFR-10`, `NFR-11`, `NFR-14`).

1. **Bersih, Tenang, Profesional (*Institutional Crisp*)**
   Minim dekorasi berlebihan. Hierarki dibentuk lewat ruang putih, garis batas halus, dan warna semantik yang hanya muncul ketika membawa arti (masuk, keluar, peringatan, error, terkunci).
2. **OCR Menyarankan, Manusia Memutuskan**
   Draf hasil pemindaian kuitansi tidak pernah tampak seperti transaksi final. Selalu ada penanda visual jelas (banner kuning *"Perlu Diperiksa"*, sorotan pada kolom berkeyakinan rendah, serta centang konfirmasi yang direset setiap kali ada perubahan kolom — `FR-OCR-08`).
3. **Mobile-First untuk Pindai, Desktop-First untuk Laporan**
   Alur unggah dan foto kuitansi dirancang nyaman di layar ponsel (`390 px`, target sentuh `≥ 44×44 px`), sedangkan buku kas dan laporan dioptimalkan untuk layar desktop lebar dan kertas cetak A4.
4. **Satu Bahasa, Satu Format**
   Seluruh teks menggunakan Bahasa Indonesia yang lugas dan ramah non-teknis, zona waktu `Asia/Jakarta` (WIB), dan nominal Rupiah bulat tanpa desimal (`Rp1.250.000`).
5. **Aksesibilitas (WCAG 2.1 AA)**
   - Kontras teks normal minimal `4.5:1`; teks besar (`≥ 18px` / `14px` tebal) dan elemen antarmuka (ikon, batas input, indikator fokus) minimal `3:1`.
   - Setiap `<input>`, `<select>`, dan `<textarea>` wajib terhubung dengan `<label for="...">` yang terlihat jelas (bukan hanya `placeholder`).
   - Navigasi keyboard penuh dengan cincin fokus terlihat (`focus-visible:ring-2 focus-visible:ring-emerald-600`).
   - Perubahan status dinamis (status antrean OCR, notifikasi reset konfirmasi, toast simpan) memakai `aria-live="polite"`.
   - Warna tidak pernah menjadi satu-satunya pembeda makna (selalu disertai ikon atau teks label, mis. `+` / `−`, badge `Batal`, badge `Keyakinan 68%`).
   - Menghormati preferensi sistem `prefers-reduced-motion: reduce`.

---

## 2. Token Desain: Warna & Tema

Tema bawaan adalah **Mode Terang (*Light Mode*)** dengan dukungan tombol pindah **Mode Gelap (*Dark Mode*)** yang disimpan di `localStorage` (`kas_theme`). Saat pengguna mencetak laporan (`@media print`), seluruh token **wajib kembali ke Mode Terang** agar hasil cetak selalu tajam dan hemat tinta.

Token CSS di bawah dirancang langsung kompatibel dengan Tailwind CSS v4 (`@theme` / custom properties) dan komponen `shadcn-vue` pada Milestone 1.

### 2.1 Permukaan, Teks, & Batas

| Token CSS | Light Mode (`:root`) | Dark Mode (`.dark`) | Penggunaan |
| --- | --- | --- | --- |
| `--bg-canvas` | `#F8FAFC` | `#0B1120` | Latar belakang halaman utama |
| `--bg-surface` | `#FFFFFF` | `#111827` | Kartu, panel, tabel, sidebar, modal |
| `--bg-subtle` | `#F1F5F9` | `#1E293B` | Header tabel, baris ringkasan, hover halus |
| `--text-primary` | `#0F172A` | `#F1F5F9` | Judul, angka utama, teks isi |
| `--text-secondary` | `#475569` | `#94A3B8` | Label kolom, keterangan, metadata |
| `--text-muted` | `#64748B` | `#64748B` | Teks pembantu, baris `void` (periksa kontras ≥ 4.5:1 di latar putih/gelap) |
| `--border-default` | `#E2E8F0` | `#1F2937` | Garis pemisah kartu, input, tabel |
| `--border-strong` | `#CBD5E1` | `#334155` | Garis input fokus-hover, header laporan |

### 2.2 Aksen Primer (Emerald / Teal Tua)

| Token CSS | Light Mode | Dark Mode | Penggunaan |
| --- | --- | --- | --- |
| `--brand-primary` | `#047857` | `#10B981` | Tombol utama, tautan aktif, cincin fokus |
| `--brand-primary-hover` | `#065F46` | `#059669` | Status hover/active tombol utama |
| `--brand-accent` | `#0F766E` | `#14B8A6` | Aksen sekunder, indikator tab, ikon aktif |
| `--brand-soft` | `#ECFDF5` | `rgba(16, 185, 129, 0.14)` | Latar item navigasi aktif, chip halus |
| `--brand-on-primary` | `#FFFFFF` | `#06281E` | Teks & ikon di atas `--brand-primary` |

### 2.3 Warna Semantik Keuangan & Status

| Makna | Teks / Ikon (Light) | Latar (Light) | Teks / Ikon (Dark) | Latar (Dark) | Keterangan |
| --- | --- | --- | --- | --- | --- |
| **Kas Masuk** | `#059669` | `#ECFDF5` | `#34D399` | `rgba(16, 185, 129, 0.14)` | Selalu diawali `+` atau label *Masuk* |
| **Kas Keluar** | `#BE123C` | `#FFF1F2` | `#FB7185` | `rgba(244, 63, 94, 0.14)` | Selalu diawali `−` atau label *Keluar* |
| **Peringatan / OCR Ragu (`< 0.75`) / Kas Tunai Negatif** | `#B45309` / `#D97706` | `#FFFBEB` (border `#F59E0B`) | `#FBBF24` | `rgba(245, 158, 11, 0.14)` (border `#D97706`) | Banner *"Perlu Diperiksa"*, input berkeyakinan rendah, peringatan duplikat |
| **Error / Blokir / OCR Gagal** | `#DC2626` | `#FEF2F2` | `#F87171` | `rgba(239, 68, 68, 0.14)` | Pesan gagal validasi, blokir kas negatif, fallback manual OCR gagal |
| **Transaksi `void` (Batal)** | `#64748B` | `#F8FAFC` | `#94A3B8` | `#0F172A` | Teks dicoret (`line-through`), badge `Batal`, tidak mengubah saldo |
| **Periode Tertutup** | `#334155` | `#E2E8F0` | `#CBD5E1` | `#1E293B` | Badge `Terkunci`, tombol edit/void dinonaktifkan |
| **Info / Keyakinan Tinggi (`≥ 0.75`)** | `#0F766E` | `#F0FDFA` | `#2DD4BF` | `rgba(20, 184, 166, 0.14)` | Badge `Keyakinan 94%`, info mode OCR |

### 2.4 Contoh Implementasi Token CSS

```css
:root {
  --bg-canvas: #f8fafc;
  --bg-surface: #ffffff;
  --bg-subtle: #f1f5f9;
  --text-primary: #0f172a;
  --text-secondary: #475569;
  --text-muted: #64748b;
  --border-default: #e2e8f0;
  --border-strong: #cbd5e1;

  --brand-primary: #047857;
  --brand-primary-hover: #065f46;
  --brand-accent: #0f766e;
  --brand-soft: #ecfdf5;
  --brand-on-primary: #ffffff;

  --in-fg: #059669;
  --in-bg: #ecfdf5;
  --out-fg: #be123c;
  --out-bg: #fff1f2;
  --warn-fg: #b45309;
  --warn-bg: #fffbeb;
  --warn-border: #f59e0b;
  --danger-fg: #dc2626;
  --danger-bg: #fef2f2;
}

.dark {
  --bg-canvas: #0b1120;
  --bg-surface: #111827;
  --bg-subtle: #1e293b;
  --text-primary: #f1f5f9;
  --text-secondary: #94a3b8;
  --text-muted: #94a3b8;
  --border-default: #1f2937;
  --border-strong: #334155;

  --brand-primary: #10b981;
  --brand-primary-hover: #059669;
  --brand-accent: #14b8a6;
  --brand-soft: rgba(16, 185, 129, 0.14);
  --brand-on-primary: #06281e;

  --in-fg: #34d399;
  --in-bg: rgba(16, 185, 129, 0.14);
  --out-fg: #fb7185;
  --out-bg: rgba(244, 63, 94, 0.14);
  --warn-fg: #fbbf24;
  --warn-bg: rgba(245, 158, 11, 0.14);
  --warn-border: #d97706;
  --danger-fg: #f87171;
  --danger-bg: rgba(239, 68, 68, 0.14);
}
```

### 2.5 Aturan Cetak (`@media print` — `FR-RPT-04`)

- Memaksa ulang variabel `:root` (Light Mode) pada `html`, `body`, dan `.dark` ketika dicetak.
- Menyembunyikan seluruh elemen navigasi, sidebar, header aplikasi, filter, tombol aksi, toast, dan preview bar (`.no-print`).
- Ukuran kertas standar A4, margin `14mm`, `color-adjust: exact` agar warna header tabel lembut tetap tercetak rapi.
- Menghindari pemotongan tabel di tengah baris (`break-inside: avoid` pada `tr`, kartu rekap, dan blok tanda tangan).

---

## 3. Tipografi & Penulisan Angka Keuangan

| Peran Teks | Font | Ukuran | Bobot | Line Height | Catatan |
| --- | --- | --- | --- | --- | --- |
| Judul Halaman (H1) | `Plus Jakarta Sans` | `22–24 px` | `700` | `1.25` | Tracking `-0.02em` |
| Judul Kartu / Seksi (H2) | `Plus Jakarta Sans` | `16–18 px` | `600` | `1.3` | Jelas dan ringkas |
| Angka KPI Dashboard | `Plus Jakarta Sans` | `24–26 px` | `700` | `1.15` | **Wajib `tabular-nums`** |
| Teks Isi / Form / Navigasi | `Inter` | `14 px` | `400–500` | `1.5` | Fallback `system-ui, sans-serif` |
| Sel Tabel (*Compact*) | `Inter` | `13 px` | `400–500` | `1.35` | Angka `tabular-nums`, rata kanan |
| Sel Tabel (*Comfortable*) | `Inter` | `14 px` | `400–500` | `1.45` | Angka `tabular-nums`, rata kanan |
| Label Kecil / Badge / Caption | `Inter` | `12 px` | `500–600` | `1.2` | Tidak boleh `< 11px` di layar utama |

**Aturan Wajib Angka Keuangan:**
- Gunakan `font-variant-numeric: tabular-nums;` (`tabular-nums` di Tailwind) pada **seluruh** nominal Rupiah, saldo awal, saldo berjalan, kartu KPI, grafik, dan kolom tanggal agar deretan digit sejajar vertikal seperti buku kas/spreadsheet.
- Seluruh kolom angka pada tabel selalu **rata kanan (`text-right`)**, termasuk header kolomnya.
- Format lewat `Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })` → contoh: `Rp12.500.000` (tanpa spasi berlebih atau desimal `,00`).
- Tanggal memakai `Intl.DateTimeFormat('id-ID', ...)` zona `Asia/Jakarta` (contoh pendek: `04 Nov 2026`; panjang: `4 November 2026`).

---

## 4. Sistem Kerapatan Hybrid (*Comfortable* + *Compact*)

Aplikasi menggabungkan dua kerapatan secara kontekstual agar nyaman di ponsel sekaligus efisien seperti spreadsheet di desktop:

| Konteks | Mode | Spesifikasi |
| --- | --- | --- |
| Form, modal, tombol, navigasi, kartu Dashboard | **Comfortable** (otomatis) | Tinggi input/tombol `40–44 px`, jarak antar elemen `12–16 px`. |
| Seluruh tampilan mobile (`≤ 700 px`) | **Comfortable** (otomatis) | Target sentuh minimum `44×44 px`, padding kartu `14–16 px`. |
| Tabel Buku Kas, Kas Masuk, Kas Keluar di desktop (`> 700 px`) | **Compact ala Spreadsheet** (default) | Padding sel `py-1.5 px-2.5` (`6px 10px`), font `13px`, garis grid vertikal/horizontal halus, *sticky header* saat scroll. |
| Toggle `Padat / Nyaman` di toolbar tabel desktop | Pilihan pengguna | Mengubah padding sel ke `py-3 px-3.5` (`12px 14px`) dan font `14px`. Disimpan di `localStorage` dengan kunci **`kas_table_density`** (`'compact'` \| `'comfortable'`). |

---

## 5. Ikonografi (`@icons-d2/vue`)

Seluruh ikon diambil dari proyek open-source [icons.d2studio.dev](https://icons.d2studio.dev/icons) melalui paket Vue resmi **`@icons-d2/vue`**.

### 5.1 Instalasi & Props (Terverifikasi)

```bash
npm install @icons-d2/vue
```

- Mendukung Vue 3.5+, ESM *tree-shakeable* (hanya ikon yang diimpor yang masuk bundle Vite).
- Props komponen: `size` (`number | string`, default `24`), `color` (default `currentColor`), `stroke-width` (default `1.5`, untuk gaya *stroked*), `title` (menambah `role="img"` dan nama aksesibel; bila kosong otomatis `aria-hidden`).

```vue
<script setup lang="ts">
import { WalletMoneyBoldDuotone, ScannerLinear } from '@icons-d2/vue'
import { FolderEmpty } from '@icons-d2/vue/sticker'
</script>

<template>
  <WalletMoneyBoldDuotone :size="24" />
  <ScannerLinear :size="18" :stroke-width="1.5" />
  <FolderEmpty :size="72" title="Belum ada transaksi" />
</template>
```

> Nama ikon *Solar* di `@icons-d2/vue` menggunakan konvensi PascalCase + akhiran gaya (mis. `home-linear` → `HomeLinear`). Saat implementasi M1, pastikan nama ekspor aktual dicek dari `manifest.json` paket `@icons-d2/vue` yang terpasang.

### 5.2 Aturan Pemakaian 2 Set Ikon

| Set & Gaya | Sumber Subpath | Ukuran | Penggunaan |
| --- | --- | --- | --- |
| **Solar — Linear** | `@icons-d2/vue` (`*Linear`) | `18–20 px`, `stroke-width="1.5"` | Navigasi sidebar, tombol aksi, filter, ikon input, aksi baris tabel (ubah, void, unduh bukti), toggle tema/kerapatan. |
| **Solar — Bold Duotone** | `@icons-d2/vue` (`*BoldDuotone`) | `22–28 px` | 4 kartu ringkasan KPI Dashboard, ikon utama banner peringatan/info/gagal, penanda status periode terkunci & header modal. |
| **withicons Sticker** | `@icons-d2/vue/sticker` (multicolor) | `64–80 px` | **Eksklusif untuk ilustrasi *empty-state*** (tidak ada transaksi pada periode, belum ada draf OCR, riwayat audit kosong). Dilarang dipakai di tombol atau navigasi. |

### 5.3 Pemetaan Ikon Fitur Utama

| Area / Fitur | Gaya | Kandidat Nama Ikon Solar / Sticker |
| --- | --- | --- |
| Dashboard | Linear | `ChartSquareLinear` / `Home2Linear` |
| Kas Masuk | Linear | `ArrowLeftDownLinear` / `DownloadMinimalisticLinear` |
| Kas Keluar | Linear | `ArrowRightUpLinear` / `UploadMinimalisticLinear` |
| Buku Kas | Linear | `Book2Linear` / `NotebookLinear` |
| Laporan Bulanan | Linear | `DocumentTextLinear` / `PrinterLinear` |
| Pindai Kuitansi (OCR) | Linear | `ScannerLinear` / `CameraLinear` |
| Audit Log | Linear | `HistoryLinear` / `ShieldCheckLinear` |
| Pengaturan | Linear | `SettingsLinear` |
| Kartu Saldo Akhir | Bold Duotone | `WalletMoneyBoldDuotone` |
| Kartu Saldo Awal | Bold Duotone | `SafeSquareBoldDuotone` |
| Kartu Total Kas Masuk | Bold Duotone | `AddCircleBoldDuotone` |
| Kartu Total Kas Keluar | Bold Duotone | `MinusCircleBoldDuotone` |
| Banner Perlu Diperiksa / Peringatan | Bold Duotone | `DangerTriangleBoldDuotone` |
| Periode Terkunci | Bold Duotone | `LockKeyholeBoldDuotone` |
| Empty State (Buku Kas / Draf / Audit) | Sticker | Ilustrasi folder / kuitansi / catatan dari `@icons-d2/vue/sticker` |

### 5.4 Kewajiban Lisensi & Atribusi

- **Solar** oleh 480 Design berlisensi **CC BY 4.0** — **wajib mencantumkan atribusi** (misalnya pada footer halaman Pengaturan/Tentang dan `docs/design.md`).
- **withicons Sticker** oleh Evergrow berlisensi **MIT**.

---

## 6. Tata Letak Responsif & Navigasi

Breakpoint utama mengikuti SRS Bagian 7.1: **`700px`** (desktop `> 700px`, mobile `≤ 700px`).

```mermaid
flowchart TB
    subgraph Desktop["Desktop (> 700 px)"]
        direction LR
        SB["Sidebar Kiri (248 px)<br/>Logo & Nama Sekolah<br/>Dashboard · Kas Masuk · Kas Keluar<br/>Buku Kas · Laporan Bulanan · Audit Log<br/>Pengaturan (Bendahara saja)<br/>Profil & Keluar"]
        subgraph MainD["Area Utama"]
            HD["Header Atas (sticky)<br/>Filter Periode & Akun<br/>Toggle Tema · Pindai Kuitansi · Tambah Transaksi"]
            CND["Konten Halaman<br/>Kartu KPI / Tabel Compact / Split OCR / Laporan A4"]
        end
        SB --- MainD
    end

    subgraph Mobile["Mobile (<= 700 px)"]
        direction TB
        HM["Bar Atas (56 px)<br/>Tombol Menu Drawer · Judul Halaman · Toggle Tema"]
        QA["Bar Aksi Cepat (Bendahara)<br/>Pindai Kuitansi (primer, >=44px) · + Tambah"]
        CNM["Konten 1 Kolom<br/>Filter Stacked · Tabel Scroll Horizontal<br/>Slide Foto OCR + Form Vertikal"]
        HM --> QA --> CNM
    end
```

### Perbedaan Tampilan Berdasarkan Peran (SRS Lampiran A)

| Elemen UI | Peran `bendahara` (Utama & Cadangan) | Peran `pembaca` (Kepala Sekolah / Yayasan) |
| --- | --- | --- |
| Navigasi Dashboard, Kas Masuk, Kas Keluar, Buku Kas, Laporan, Audit Log | Tampil | Tampil |
| Navigasi Pengaturan (Profil, Umum, Pengguna, Akun, Kategori, Sumber Dana, Template, Periode) | Tampil | **Disembunyikan** |
| Tombol **"Pindai Kuitansi"** & **"Tambah Transaksi"** | Tampil | **Disembunyikan** |
| Tombol **Ubah** & **Void** pada transaksi | Tampil (jika periode terbuka) | **Disembunyikan** |
| Badge Peran di Header/Sidebar | `Bendahara` | `Pembaca (Hanya Lihat)` |

> Pengamanan sesungguhnya tetap ditegakkan di backend melalui Laravel Policy (`FR-AUTH-05`); menyembunyikan tombol hanya meningkatkan kejelasan UI.

---

## 7. Spesifikasi 5 Layar Kunci MVP & Pola Interaksi Khusus

### 7.1 Layar 1 — Login & App Shell (`FR-AUTH-01..03`, `FR-AUTH-07`, `FR-AUTH-08`)
- Kartu login terpusat dengan identitas sekolah (logo, nama sekolah, subjudul *"Buku Kas Sekolah"*).
- Kolom Email, Kata Sandi (dengan tombol lihat/sembunyikan), checkbox *Ingat saya*, tombol utama **Masuk**, dan tautan **Lupa kata sandi?**.
- **Tanpa tautan/tombol "Daftar"** (`FR-AUTH-07` — registrasi publik dimatikan).
- Area pesan jelas di atas tombol untuk: batas percobaan gagal (`FR-AUTH-02`) dan pesan akun dinonaktifkan (`FR-AUTH-08`).
- Di bagian bawah kartu: catatan tenang *"Akun dikelola oleh Bendahara Sekolah."*

### 7.2 Layar 2 — Dashboard (`FR-LED-03`, `FR-LED-04`)
- Filter periode (bulan `YYYY-MM`) dan filter akun (`Semua Akun` atau akun spesifik).
- **4 Kartu KPI** (ikon Solar Bold Duotone, angka `tabular-nums`):
  1. Saldo Akhir (diberi penekanan warna primer Emerald).
  2. Saldo Awal.
  3. Total Kas Masuk (aksen hijau masuk).
  4. Total Kas Keluar (aksen merah keluar).
- **Grafik Batang Arus Kas** (Penerimaan vs Pengeluaran per minggu/rentang tanggal) dengan legenda jelas dan kontras aman di Light/Dark Mode.
- **Daftar Transaksi Periode** (terbaru, tautan ke `/buku-kas` untuk daftar lengkap).
- Tombol cepat **Pindai Kuitansi** (menuju `/scans/create`) dan **Tambah Transaksi** (hanya untuk bendahara).

### 7.3 Layar 3 — Buku Kas, Kas Masuk, & Kas Keluar (`FR-LED-01..05`, Lampiran B)
- Toolbar atas: tab/mode `Semua (Buku Kas)` / `Kas Masuk` / `Kas Keluar`, toggle kerapatan **`Padat / Nyaman`**, dan filter Periode & Akun.
- Baris pertama selalu **Saldo Awal Periode** (latar `--bg-subtle`, tanpa nomor bukti).
- Baris transaksi diurutkan `trx_date ASC, id ASC` (`FR-LED-02`). Kolom: Tanggal, Uraian & Toko/Penerima, Kategori, Sumber Dana, Akun, No. Bukti, Kas Masuk (`text-right`), Kas Keluar (`text-right`), Saldo Berjalan (`text-right`, tebal), Status/Aksi.
- **Aturan Lampiran B pada Kas Masuk / Kas Keluar**: baris lawan jenis disembunyikan, namun nilai **Saldo Berjalan tetap menghitung seluruh transaksi `posted` pada periode** — tampilkan catatan kecil di atas tabel: *"Baris lawan jenis disembunyikan, namun tetap dihitung dalam Saldo Berjalan."*
- Baris `void`: latar redup, nominal dan uraian dicoret (`line-through`), badge `Batal` + alasan batal dapat dibaca, tidak mengubah saldo.
- Baris penutup **Total Periode & Saldo Akhir**.
- **Empty-state**: tampilkan ilustrasi **withicons Sticker**, pesan ramah (*"Belum ada transaksi pada periode ini."*), dan tombol aksi cepat untuk bendahara.

### 7.4 Layar 4 — Pindai & Verifikasi Kuitansi OCR (`FR-OCR-01..16`, `US-11..15`, `US-20`)
- **Halaman Unggah (`/scans/create`)**: tombol besar **Ambil Foto** (`capture="environment"`) dan **Pilih dari Galeri**, mendukung **1 sampai 5 foto bersambung** untuk kuitansi panjang, pratinjau urutan foto + tombol hapus, kompresi sisi klien (max 1600 px, JPEG 0.82), indikator status (`queue` dengan polling atau `sync` langsung), serta keterangan jelas bila sakelar OCR sedang nonaktif (mode manual).
- **Halaman Verifikasi (`Verify.vue`)**:
  - Desktop: **split 2 kolom** — kiri pemirsa foto (zoomable + thumbnail 1–5 foto), kanan form verifikasi.
  - Mobile: **bertumpuk vertikal** — slide foto yang bisa digeser & diperbesar di atas, form nyaman di bawah.
  - Banner kuning **"Perlu Diperiksa — Draf hasil OCR belum masuk buku kas"**.
  - Peringatan non-blocking bila terdeteksi potensi duplikat (`FR-TRX-07` — hash berkas sama atau kombinasi tanggal, nominal, toko sama).
  - **Sorotan keyakinan**: kolom di bawah ambang `0.75` mendapat latar amber (`--warn-bg`), garis batas `--warn-border`, dan badge `Keyakinan 68%` (bisa juga penanda `Tulis Tangan`).
  - Field **Jenis Kuitansi (`receipt_type`)**: pilihan `struk`, `nota_cetak`, `tulis_tangan`, `bukti_transfer`, `lainnya` — memilih `tulis_tangan` otomatis menyinkronkan penanda `is_handwritten`.
  - **Fallback OCR Gagal (`FR-OCR-10`)**: bila status `failed`, banner berubah merah lembut dengan pesan jelas dan form manual tetap terbuka dengan **seluruh foto kuitansi tetap terlihat**.
  - **Aturan Wajib Reset Konfirmasi (`FR-OCR-08`)**: checkbox *"Saya sudah mencocokkan seluruh draf dengan kuitansi fisik"*. Tombol **"Simpan ke Buku Kas"** *disabled* sampai dicentang. **Mengubah field input/select apa pun otomatis mengosongkan centang** dan memunculkan pesan `aria-live="polite"`.

### 7.5 Layar 5 — Laporan Bulanan (`FR-RPT-01..07`, `BR-10`, `BR-11`)
- Toolbar kontrol (`.no-print`): pilih **Periode**, **Akun**, **Template Laporan** (multi-template), tombol **Cetak Laporan**, **Unduh PDF**, dan **Unduh Excel**.
- Kanvas laporan menyerupai kertas A4 putih (meski Dark Mode aktif, area preview tetap berpenampilan kertas bersih agar sama dengan PDF/hasil cetak):
  1. Kop Sekolah (logo, nama, alamat) + judul & subjudul dari template.
  2. Ringkasan Saldo Awal, Total Masuk, Total Keluar, Saldo Akhir.
  3. Tabel Rincian Transaksi (opsional menyertakan atau menyembunyikan baris `void` sesuai template).
  4. Rekap per Kategori (Masuk & Keluar), Rekap per Akun (Saldo Awal, Masuk, Keluar, Saldo Akhir), Rekap per **Sumber Dana** (**arus masuk & keluar periode saja**, tanpa saldo berjalan terpisah — `BR-10`).
  5. Daftar Nomor Bukti / Lampiran (dapat di-toggle template — `FR-RPT-06`).
  6. Blok Tanda Tangan (Kepala Sekolah & Bendahara Sekolah).
- Perubahan template hanya mengatur susunan/visibilitas bagian, **angka tidak berubah sedikit pun** (`BR-11`).

### 7.6 Pola State & Peringatan Aturan Bisnis

| Aturan | Pola Visual di UI |
| --- | --- |
| **`BR-04` Periode Tertutup** | Banner informasi Slate/Indigo *"Periode ini sudah ditutup (Terkunci). Perubahan transaksi tidak diizinkan."* Tombol Tambah/Ubah/Void dinonaktifkan. |
| **`BR-06` Saldo Kas Tunai Negatif** | Mode bawaan (`warn`): dialog/banner amber dengan proyeksi saldo akhir negatif + checkbox konfirmasi *"Lanjutkan meskipun saldo Kas Tunai menjadi negatif"*. Mode `block`: pesan error merah, tombol simpan ditolak. |
| **`BR-12` Saldo Awal Akun Terkunci** | Input `opening_balance` & `opening_date` menjadi *read-only* dengan ikon gembok dan teks bantu *"Terkunci karena akun sudah memiliki transaksi. Gunakan transaksi koreksi bila perlu."* |
| **`BR-13` Bukti Wajib (≥ Rp100.000)** | Label *"Bukti Wajib"* beraksen amber muncul otomatis ketika jenis = Keluar dan nominal ≥ ambang pengaturan (`0` = nonaktif). |

---

## 8. Atribusi Sumber

- **Solar Icon Set** oleh 480 Design — lisensi CC BY 4.0 (diakses melalui `@icons-d2/vue` / [icons.d2studio.dev](https://icons.d2studio.dev/icons)).
- **withicons Sticker** oleh Evergrow — lisensi MIT (diakses melalui `@icons-d2/vue/sticker`).
- **Plus Jakarta Sans** & **Inter** — Google Fonts (OFL 1.1).
