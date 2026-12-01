# Sistem Desain — Buku Kas Sekolah (Gaya Attio)

Versi 2.0 · 25 Desember 2026 · Referensi visual: [style.md](style.md) (Attio Companies Table View) · Pasangan dokumen: [PRD.md](artifacts/PRD.md), [SRS.md](artifacts/SRS.md), [ADR-006](adr/006-design-system-dan-ikonografi.md)

Pratinjau visual interaktif tersedia di [design-mockup.html](design-mockup.html) (buka langsung di browser, tanpa server — sudah dilengkapi *live switcher* tema, viewport, peran, dan 4 paket ikon).

---

## 1. Prinsip Desain: *Quiet Precision Workspace* (Gaya Attio)

Estetika utama mengadopsi **Attio** sebagaimana dirujuk dalam [style.md](style.md) (*Attio Companies table view with keyboard shortcut tooltip*), selaras dengan kebersihan produk modern seperti Plane, Akiflow, Fathom Analytics, dan Cerbos:

1. **Monokrom Netral dengan Aksen Terukur**
   Permukaan didominasi putih bersih dan abu-abu sangat halus. Warna terang hanya muncul pada elemen bermakna: status kas masuk/keluar, peringatan OCR, fokus interaktif, dan ikon *Sticker* multicolor yang menonjol rapi di atas kanvas tenang.
2. **Tanpa *"Boxes Within Boxes"***
   Hindari kartu berborder tebal di dalam kartu berborder lain. Pisahkan hierarki lewat pergeseran nada latar tipis (`#FBFBFC` sidebar vs `#FFFFFF` area kerja) dan garis **hairline `1px`** (`#E6E8EC` light / `#23272E` dark). Radius sudut terkendali: `6px` tombol/input/chip, `8–10px` panel, `4px` tag pintasan keyboard (`<kbd>`).
3. **Keyboard-First Affordance**
   Item navigasi sidebar menampilkan **tooltip pintasan keyboard bergaya Attio** saat hover (contoh: `Dashboard` `[G]` `[D]`, `Buku Kas` `[G]` `[B]`, `Pindai Kuitansi` `[G]` `[P]`, `Laporan Bulanan` `[G]` `[L]`), ditambah tombol pencarian/lompat cepat `⌘K` / `Ctrl+K`.
4. **Data Grid ala *Attio Companies***
   Tabel Buku Kas, Kas Masuk, dan Kas Keluar membentang **penuh (*edge-to-edge*)** di dalam kanvas dengan garis kisi halus, *sticky header* berikon tipe kolom, *rich object cells* (chip kategori & sumber dana dengan border `1px` lembut, titik indikator warna akun, nomor bukti monospace), nominal `tabular-nums` rata kanan, hover baris super halus, dan footer total lengket.
5. **OCR Menyarankan, Manusia Memutuskan**
   Draf hasil OCR selalu terlihat jelas sebagai data sementara yang belum masuk buku kas (banner kuning *"Perlu Diperiksa"*, sorotan amber pada field ragu `< 0.75`, dan reset centang konfirmasi otomatis setiap ada perubahan kolom — `FR-OCR-08`).
6. **Aksesibilitas (WCAG 2.1 AA) & Lokalisasi (`NFR-09`, `NFR-10`, `NFR-14`)**
   - Kontras teks normal `≥ 4.5:1`, elemen UI & teks besar `≥ 3:1`.
   - Seluruh input memiliki `<label for="...">`, navigasi keyboard penuh (`focus-visible`), notifikasi dinamis `aria-live="polite"`, dan menghormati `prefers-reduced-motion: reduce`.
   - Bahasa Indonesia ramah non-teknis, zona `Asia/Jakarta` (WIB), nominal Rupiah bulat tanpa desimal (`Rp12.500.000`).

---

## 2. Token Desain: Warna & Tema (Light Default + Dark Toggle + Forced-Light Print)

Tema bawaan adalah **Mode Terang (*Light Mode*)** dengan toggle **Mode Gelap (*Dark Mode*)** yang disimpan di `localStorage` (`kas_theme`). Saat dicetak (`@media print` — `FR-RPT-04`), seluruh token **dipaksa kembali ke Mode Terang**.

### 2.1 Permukaan, Teks, & Garis Hairline

| Token CSS | Light Mode (`:root`) | Dark Mode (`.dark`) | Penggunaan |
| --- | --- | --- | --- |
| `--bg-canvas` | `#FFFFFF` | `#0D0E10` | Kanvas area kerja & tabel *edge-to-edge* |
| `--bg-sidebar` | `#FBFBFC` | `#111316` | Sidebar kiri minimalis |
| `--bg-surface` | `#FFFFFF` | `#15171B` | Panel elevated, modal, dropdown, kartu KPI |
| `--bg-subtle` | `#F4F5F7` | `#1C1F24` | Header tabel, chip netral, baris total |
| `--bg-hover` | `#F7F8FA` | `#191C21` | Hover baris tabel & item navigasi |
| `--text-primary` | `#1B1D21` | `#EFF1F4` | Judul, isi utama, angka saldo (charcoal lembut) |
| `--text-secondary` | `#5C6470` | `#9AA2AE` | Label kolom, subjudul, metadata |
| `--text-muted` | `#848C99` | `#6E7682` | Keterangan kecil, ikon tidak aktif, baris `void` |
| `--border-default` | `#E6E8EC` | `#23272E` | Garis hairline utama |
| `--border-subtle` | `#EFF1F4` | `#1B1E24` | Garis kisi dalam tabel (*spreadsheet grid*) |
| `--border-strong` | `#D0D5DD` | `#323741` | Border input, tombol sekunder, footer total |

### 2.2 Tombol Primer & Aksen Terukur

| Token CSS | Light Mode | Dark Mode | Penggunaan |
| --- | --- | --- | --- |
| `--btn-primary-bg` | `#1B1D21` | `#F3F4F6` | Tombol aksi utama bergaya Attio (charcoal / crisp light) |
| `--btn-primary-hover` | `#2E323A` | `#E5E7EB` | Hover tombol utama |
| `--btn-primary-fg` | `#FFFFFF` | `#0D0E10` | Teks di atas tombol utama |
| `--brand-accent` | `#0F766E` | `#10B981` | Cincin fokus, indikator tab/nav aktif, sorotan terukur |
| `--brand-accent-soft` | `#F0FDFA` | `rgba(16, 185, 129, 0.14)` | Latar halus status aktif / chip info |

### 2.3 Warna Semantik Chip & Status (Soft Fill + Hairline 1px)

| Makna | Teks (Light) | Latar (Light) | Border (Light) | Teks (Dark) | Latar (Dark) |
| --- | --- | --- | --- | --- | --- |
| **Kas Masuk** | `#047857` | `#ECFDF5` | `#A7F3D0` | `#34D399` | `rgba(16, 185, 129, 0.14)` |
| **Kas Keluar** | `#BE123C` | `#FFF1F2` | `#FECDD3` | `#FB7185` | `rgba(244, 63, 94, 0.14)` |
| **Peringatan / OCR Ragu (`< 0.75`)** | `#92400E` | `#FFFBEB` | `#F59E0B` | `#FDE68A` | `rgba(245, 158, 11, 0.14)` |
| **Error / Blokir / OCR Gagal** | `#B91C1C` | `#FEF2F2` | `#FCA5A5` | `#FCA5A5` | `rgba(239, 68, 68, 0.14)` |
| **Transaksi `void` (Batal)** | `#64748B` | `#F8FAFC` | `#CBD5E1` | `#94A3B8` | `#15171B` |
| **Sumber Dana (BOS / SPP / Komite / Donasi)** | Berbeda per label (netral-tinted) | Soft tint | Hairline `1px` | High-contrast tint | Opacity `0.14` |

### 2.4 Aturan Cetak (`@media print` — `FR-RPT-04`)

- Memaksa ulang token Light Mode (`:root`) walaupun user sedang berada di Dark Mode.
- Menyembunyikan sidebar, topbar, tooltip, kontrol view, toast, dan preview bar (`.no-print`).
- Kertas A4, margin `14mm`, `print-color-adjust: exact`, serta `break-inside: avoid` pada baris tabel dan blok tanda tangan.

---

## 3. Tipografi & Penulisan Angka Keuangan

Utamakan keluarga font **`Inter`** (selaras gaya Attio; fallback `system-ui, -apple-system, sans-serif`) dengan bobot terkendali (`400 / 500 / 600`) agar bersih dan ringan dipindai.

| Peran Teks | Ukuran | Bobot | Tracking | Line Height | Catatan |
| --- | --- | --- | --- | --- | --- |
| Judul Halaman / Breadcrumb | `14–16 px` | `600` | `-0.01em` | `1.3` | Header tipis `48px` ala Attio |
| Heading Seksi / Modal | `17–20 px` | `600` | `-0.02em` | `1.25` | Tidak terlalu gemuk |
| Angka KPI Dashboard | `22–24 px` | `600` | `-0.02em` | `1.15` | **Wajib `tabular-nums`** |
| Teks UI & Form | `13.5–14 px` | `400–500` | `0` | `1.45` | Label input `12.5px` bobot `500` |
| Sel Tabel (*Compact* default) | `13 px` | `400–500` | `0` | `1.35` | Padding `6px 10px`, kisi hairline |
| Sel Tabel (*Comfortable*) | `13.5–14 px` | `400–500` | `0` | `1.45` | Padding `11px 14px` |
| Nomor Bukti / Shortcut `<kbd>` | `11–12 px` | `500` | `0.01em` | `1.2` | Font monospace (`ui-monospace`) |

**Aturan Angka:**
- Seluruh nominal, saldo, grafik, dan tanggal wajib memakai **`tabular-nums`**.
- Kolom angka di tabel selalu **rata kanan (`text-right`)**.
- Format Rupiah `Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })` → `Rp12.500.000`.

---

## 4. Kerapatan Hybrid (*Comfortable* + *Compact*)

| Konteks | Mode | Spesifikasi |
| --- | --- | --- |
| Form, modal, tombol, navigasi, kartu KPI | **Comfortable** | Target tinggi `40–44 px`, jarak lega `12–16 px`. |
| Seluruh tampilan mobile (`≤ 700 px`) | **Comfortable** | Target sentuh minimum `44×44 px`, layout 1 kolom. |
| Tabel Buku Kas, Kas Masuk, Kas Keluar (desktop `> 700 px`) | **Compact ala Attio** (default) | Padding sel `6px 10px`, *sticky header*, garis kisi `--border-subtle`. |
| Toggle `Padat / Nyaman` | Preferensi pengguna | Disimpan di `localStorage` kunci **`kas_table_density`** (`'compact'` \| `'comfortable'`). |

---

## 5. Ikonografi Dinamis (`@icons-d2/vue` — Default `sticker`)

Aplikasi menggunakan paket [icons.d2studio.dev](https://icons.d2studio.dev/icons) (**`@icons-d2/vue`**) melalui **komponen pembungkus `<AppIcon name="..." :size="18" />`** dan composable **`useIconPack()`**. Pengguna dapat mengganti paket ikon sesuai selera lewat **Preferensi Tampilan** (footer sidebar atau halaman Pengaturan). Preferensi disimpan di `localStorage` dengan kunci **`kas_icon_pack`**.

### 5.1 Empat Pilihan Paket Ikon

| Nilai `kas_icon_pack` | Paket / Subpath `@icons-d2/vue` | Karakter Visual | Lisensi |
| --- | --- | --- | --- |
| **`sticker`** *(Default)* | `@icons-d2/vue/sticker` | Ikon stiker multicolor ekspresif yang hidup di atas kanvas monokrom Attio. | MIT |
| **`solar`** | `@icons-d2/vue` | Solar Linear (navigasi/aksi) & Bold Duotone (KPI/status). | CC BY 4.0 *(wajib atribusi 480 Design)* |
| **`vadivam`** | `@icons-d2/vue/vadivam` | Garis tipis geometris minimalis, paling dekat dengan estetika Attio murni. | MIT |
| **`pixelarticons`** | `@icons-d2/vue/pixelarticons` | Gaya kotak retro pixel opsional. | MIT |

### 5.2 Pemetaan Semantik & *Tree-Shaking*

Agar ukuran bundle Vite tetap ramping untuk *shared hosting*, registry `AppIcon` hanya mengimpor **~20 ikon semantik terpilih** per paket (bukan seluruh 14.263 ikon):

| Nama Semantik (`<AppIcon name="...">`) | Konteks | Catatan Gaya di `solar` |
| --- | --- | --- |
| `dashboard` | Sidebar Dashboard | Linear |
| `cash-in` | Sidebar & tab Kas Masuk | Linear |
| `cash-out` | Sidebar & tab Kas Keluar | Linear |
| `ledger` | Sidebar Buku Kas | Linear |
| `scan` | Sidebar & CTA Pindai Kuitansi | Linear |
| `report` | Sidebar Laporan Bulanan | Linear |
| `audit` | Sidebar Audit Log | Linear |
| `settings` | Sidebar Pengaturan | Linear |
| `wallet` | Kartu Saldo Akhir | Bold Duotone |
| `safe` | Kartu Saldo Awal | Bold Duotone |
| `plus-circle` | Kartu Total Kas Masuk | Bold Duotone |
| `minus-circle` | Kartu Total Kas Keluar | Bold Duotone |
| `warning` | Banner Perlu Diperiksa / Peringatan OCR | Bold Duotone |
| `lock` | Periode Terkunci / Saldo Awal Terkunci | Bold Duotone |
| `empty-folder` | Ilustrasi *empty-state* (64–84 px) | Sticker (atau set aktif) |

```vue
<script setup lang="ts">
import { useIconPack } from '@/composables/useIconPack'
import AppIcon from '@/components/AppIcon.vue'

const { iconPack, setIconPack } = useIconPack()
// iconPack default = 'sticker' (disimpan di localStorage 'kas_icon_pack')
</script>

<template>
  <AppIcon name="ledger" :size="18" />
  <select :value="iconPack" @change="setIconPack(($event.target as HTMLSelectElement).value)">
    <option value="sticker">Sticker (Default)</option>
    <option value="solar">Solar</option>
    <option value="vadivam">Vadivam</option>
    <option value="pixelarticons">Pixelarticons</option>
  </select>
</template>
```

> Saat instalasi `@icons-d2/vue` pada Milestone 1, verifikasi nama ekspor aktual setiap paket dari `manifest.json` bawaan paket sebelum menulis registry `src/components/iconRegistry.ts`.

---

## 6. Tata Letak Responsif & Tooltip Pintasan Keyboard

Breakpoint utama mengikuti SRS Bagian 7.1: **`700px`**.

```mermaid
flowchart TB
    subgraph Desktop["Desktop (> 700 px) — Gaya Attio"]
        direction LR
        SB["Sidebar (236 px, #FBFBFC)<br/>Workspace Sekolah<br/>Cari Cepat (⌘K)<br/>Navigasi + Hover Tooltip Shortcut<br/>Preferensi Ikon (Sticker/Solar/Vadivam/Pixel)<br/>Profil Pengguna"]
        subgraph MainD["Kanvas Kerja (#FFFFFF)"]
            HD["Header Tipis (48 px)<br/>Breadcrumb / Judul · Toggle Tema<br/>CTA Pindai Kuitansi · + Tambah"]
            VB["View Bar (Kontekstual)<br/>Filter Periode & Akun · Mode Tampil · Padat/Nyaman"]
            CND["Konten Edge-to-Edge<br/>KPI / Tabel Hairline / Split OCR / Kertas A4"]
        end
        SB --- MainD
    end

    subgraph Mobile["Mobile (<= 700 px)"]
        direction TB
        HM["Bar Atas (52 px)<br/>Menu Drawer · Judul · Toggle Tema"]
        QA["Bar Aksi Cepat (Bendahara)<br/>Pindai Kuitansi (>=44px) · + Tambah"]
        CNM["Konten 1 Kolom<br/>Tabel Scroll Horizontal · Slide Foto OCR"]
        HM --> QA --> CNM
    end
```

### Pintasan Keyboard Standar (Opsional, Tidak Mengganggu Input)

| Pintasan | Tujuan |
| --- | --- |
| `G` lalu `D` | Buka **Dashboard** |
| `G` lalu `I` | Buka **Kas Masuk** |
| `G` lalu `O` | Buka **Kas Keluar** |
| `G` lalu `B` | Buka **Buku Kas** |
| `G` lalu `P` | Buka **Pindai Kuitansi** (Bendahara saja) |
| `G` lalu `L` | Buka **Laporan Bulanan** |
| `⌘K` / `Ctrl+K` | Buka pencarian cepat *(rencana fitur utilitas)* |

---

## 7. Spesifikasi 5 Layar Kunci MVP & State Aturan Bisnis

1. **Layar 1 — Login & App Shell (`FR-AUTH-01..03`, `FR-AUTH-07`, `FR-AUTH-08`)**:
   Form bersih di atas kanvas tenang tanpa tautan registrasi publik; informasi jelas untuk pembatasan percobaan gagal & akun nonaktif.
2. **Layar 2 — Dashboard (`FR-LED-03`, `FR-LED-04`)**:
   4 kartu KPI hairline (tanpa gradien berat), angka `tabular-nums`, grafik batang arus kas mingguan bersih, daftar transaksi terbaru.
3. **Layar 3 — Buku Kas, Kas Masuk, & Kas Keluar (`FR-LED-01..05`, Lampiran B)**:
   Data grid *edge-to-edge* ala *Attio Companies*: baris saldo awal, *rich pill cells*, titik indikator akun, baris `void` dicoret + alasan, catatan Lampiran B saat tab Kas Masuk/Keluar aktif, toggle `Padat / Nyaman`, serta *empty-state* mengikuti paket ikon aktif.
4. **Layar 4 — Pindai & Verifikasi Kuitansi OCR (`FR-OCR-01..16`, `US-11..15`, `US-20`)**:
   Split 2 kolom (desktop) / bertumpuk vertikal (mobile): slide 1–5 foto zoomable di kiri, form verifikasi di kanan dengan banner kuning *"Perlu Diperiksa"*, sorotan amber `< 0.75`, peringatan duplikat non-blocking, pilihan `receipt_type` sinkron `is_handwritten`, simulasi/fallback manual `FR-OCR-10` saat gagal, serta **reset centang konfirmasi otomatis `FR-OCR-08`**.
5. **Layar 5 — Laporan Bulanan (`FR-RPT-01..07`, `BR-10`, `BR-11`)**:
   Toolbar multi-template & ekspor (Cetak / PDF / Excel); pratinjau kertas A4 selalu terang dengan kop sekolah, saldo awal, rincian, rekap Kategori, Akun, Sumber Dana (arus masuk & keluar saja), daftar nomor bukti, dan blok tanda tangan.

### Ringkasan Pola State Aturan Bisnis
- **`BR-04` Periode Tertutup**: banner slate *"Terkunci"*, seluruh aksi tulis dinonaktifkan.
- **`BR-06` Kas Tunai Negatif**: mode `warn` menampilkan dialog konfirmasi amber; mode `block` menolak simpan.
- **`BR-12` Saldo Awal Terkunci**: input `opening_balance` & `opening_date` menjadi *read-only* dengan ikon `lock`.
- **`BR-13` Bukti Wajib (≥ Rp100.000)**: badge *"Bukti Wajib"* amber muncul dinamis saat Kas Keluar ≥ ambang.

---

## 8. Atribusi Lisensi Ikon & Font

- **withicons Sticker** oleh Evergrow — MIT (`@icons-d2/vue/sticker`).
- **Solar** oleh 480 Design — **CC BY 4.0** (`@icons-d2/vue`, atribusi wajib ditampilkan di aplikasi/dokumentasi saat paket Solar tersedia).
- **Vadivam** oleh Praveen Juge — MIT (`@icons-d2/vue/vadivam`).
- **Pixelarticons** oleh Gerrit Halfmann — MIT (`@icons-d2/vue/pixelarticons`).
- **Inter** — Google Fonts (OFL 1.1).
