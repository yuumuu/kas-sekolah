# Sistem Desain — Buku Kas Sekolah (Gaya Attio)

Versi 2.2 · 25 Desember 2026 · Referensi visual: [style.md](style.md) & tangkapan layar *Attio Companies Table View* · Pasangan dokumen: [PRD.md](artifacts/PRD.md), [SRS.md](artifacts/SRS.md), [ADR-006](adr/006-design-system-dan-ikonografi.md)

Pratinjau visual interaktif tersedia di [design-mockup.html](design-mockup.html) (buka langsung di browser, tanpa server — sudah dilengkapi *live switcher* tema, viewport, peran, dan 4 paket ikon).

---

## 1. Prinsip Desain: *Quiet Precision Workspace* (Gaya Attio)

Estetika utama mengadopsi **Attio** sebagaimana dirujuk dalam [style.md](style.md) (*Attio Companies table view with keyboard shortcut tooltip*), selaras dengan kebersihan produk modern seperti Plane, Akiflow, Fathom Analytics, dan Cerbos:

1. **Monokrom Netral dengan Aksen Terukur**
   Permukaan didominasi putih bersih dan abu-abu sangat halus. Warna terang hanya muncul pada elemen bermakna: status kas masuk/keluar, peringatan OCR, fokus interaktif, dan ikon *Sticker* multicolor yang menonjol rapi di atas kanvas tenang.
2. **Tanpa *"Boxes Within Boxes"***
   Hindari kartu berborder tebal di dalam kartu berborder lain. Pisahkan hierarki lewat pergeseran nada latar tipis (`#FAFAFA` sidebar vs `#FFFFFF` kanvas utama) dan garis **hairline `1px`** (`#ECEEF2` light / `#23272E` dark). Radius sudut terkendali: `6px` tombol/input/chip, `8–10px` panel, `4px` tag pintasan keyboard (`<kbd>`).
3. **Keyboard-First Affordance (Format Tooltip Attio)**
   Item navigasi sidebar menampilkan **tooltip kapsul gelap `#1F2124` bergaya Attio** saat hover dengan format: **`"Buka halaman Buku Kas"` `[G]` `lalu` `[B]`** (meniru *Go to all companies page `[G]` then `[C]`*), ditambah baris `Search` (`⌘ K`) dan tombol kotak aksi cepat di sebelahnya.
4. **Header 3-Tingkat & Data Grid ala *Attio Companies***
   - **Baris 1 (44 px)**: ikon & judul halaman di kiri; badge peran, toggle tema, dan tombol bantuan `?` di kanan.
   - **Baris 2 — View & Actions Bar (44 px)**: pemilih view (`Semua Buku Kas ⌄` / `Kas Masuk` / `Kas Keluar`) + tombol `Pengaturan tampilan ⌄` (popover kerapatan `Padat / Nyaman` & pratinjau Empty-State) di kiri; tombol sekunder `Pindai Kuitansi` + tombol primer **Attio Blue** **`+ Tambah Transaksi`** di kanan.
   - **Baris 3 — Sort & Filter Strip (40 px)**: chip filter ringkas di atas tabel (`Urut: Tanggal, ID`, `Filter: Semua Akun`, `Periode: November 2026`).
   - **Tabel *edge-to-edge***: header kolom **putih bersih (`#FFFFFF`, `36 px`)** dengan ikon tipe kolom kecil, garis kisi `#ECEEF2`, penanda kotak status di kolom kiri, nomor bukti berwarna biru tautan (`#266DF0`), *rich pill cells* kategori & sumber dana, titik warna akun, nominal `tabular-nums` rata kanan, dan **sticky bottom summary bar (`36 px`)** ala Attio (`8 baris` + angka ringkasan saldo lurus di bawah kolom).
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
| `--bg-canvas` | `#FFFFFF` | `#0D0E10` | Kanvas area kerja, header tabel putih bersih & grid *edge-to-edge* |
| `--bg-sidebar` | `#FAFAFA` | `#111316` | Sidebar kiri minimalis (`232 px`) |
| `--bg-surface` | `#FFFFFF` | `#15171B` | Panel elevated, modal, popover, kartu KPI |
| `--bg-subtle` | `#F4F5F7` | `#1C1F24` | Chip netral, baris pembuka saldo awal |
| `--bg-hover` | `#F9FAFB` | `#181B20` | Hover baris tabel sangat halus |
| `--bg-active` | `#EFEFF2` | `#1F2229` | Item navigasi sidebar aktif |
| `--text-primary` | `#1B1D21` | `#EFF1F4` | Judul, isi utama, angka saldo |
| `--text-secondary` | `#667085` | `#9AA2AE` | Header kolom, label filter, subjudul |
| `--text-muted` | `#848C99` | `#6E7682` | Placeholder, `lalu` pada tooltip, baris `void` |
| `--border-default` | `#E4E7EC` | `#23272E` | Garis hairline utama |
| `--border-subtle` | `#ECEEF2` | `#1B1E24` | Garis kisi dalam tabel (*spreadsheet grid*) |
| `--border-strong` | `#D0D5DD` | `#323741` | Border input, popover, garis atas footer |

### 2.2 Tombol Primer (*Attio Blue*) & Aksen Tautan

| Token CSS | Light Mode | Dark Mode | Penggunaan |
| --- | --- | --- | --- |
| `--btn-primary-bg` | `#266DF0` | `#3B82F6` | Tombol aksi utama (`+ Tambah Transaksi`, `Masuk`, `Simpan ke Buku Kas`, `Cetak Laporan`) |
| `--btn-primary-hover` | `#1D5CD6` | `#2563EB` | Hover tombol utama |
| `--btn-primary-fg` | `#FFFFFF` | `#FFFFFF` | Teks di atas tombol utama |
| `--link-fg` | `#266DF0` | `#60A5FA` | Tautan nomor bukti (`BKM-2611-001`) & link interaktif |
| `--brand-accent` | `#266DF0` | `#3B82F6` | Cincin fokus keyboard & indikator tab aktif |
| `--brand-accent-soft` | `#EFF6FF` | `rgba(59, 130, 246, 0.14)` | Latar halus status info / badge aktif |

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
| **`solar`** | `@icons-d2/vue` | **Solar Bold Duotone** (`*BoldDuotone`) seragam untuk seluruh navigasi, tombol aksi, kartu KPI, dan status. | CC BY 4.0 *(wajib atribusi 480 Design)* |
| **`vadivam`** | `@icons-d2/vue/vadivam` | Garis tipis geometris minimalis, paling dekat dengan estetika Attio murni. | MIT |
| **`pixelarticons`** | `@icons-d2/vue/pixelarticons` | Gaya kotak retro pixel opsional. | MIT |

### 5.2 Pemetaan Semantik & *Tree-Shaking*

Agar ukuran bundle Vite tetap ramping untuk *shared hosting*, registry `AppIcon` hanya mengimpor **~20 ikon semantik terpilih** per paket (bukan seluruh 14.263 ikon):

| Nama Semantik (`<AppIcon name="...">`) | Konteks | Catatan Gaya di `solar` |
| --- | --- | --- |
| `dashboard` | Sidebar Dashboard | Bold Duotone (`*BoldDuotone`) |
| `cash-in` | Sidebar & tab Kas Masuk | Bold Duotone (`*BoldDuotone`) |
| `cash-out` | Sidebar & tab Kas Keluar | Bold Duotone (`*BoldDuotone`) |
| `ledger` | Sidebar Buku Kas | Bold Duotone (`*BoldDuotone`) |
| `scan` | Sidebar & CTA Pindai Kuitansi | Bold Duotone (`*BoldDuotone`) |
| `report` | Sidebar Laporan Bulanan | Bold Duotone (`*BoldDuotone`) |
| `audit` | Sidebar Audit Log | Bold Duotone (`*BoldDuotone`) |
| `settings` | Sidebar Pengaturan | Bold Duotone (`*BoldDuotone`) |
| `wallet` | Kartu Saldo Akhir | Bold Duotone (`*BoldDuotone`) |
| `safe` | Kartu Saldo Awal | Bold Duotone (`*BoldDuotone`) |
| `plus-circle` | Kartu Total Kas Masuk | Bold Duotone (`*BoldDuotone`) |
| `minus-circle` | Kartu Total Kas Keluar | Bold Duotone (`*BoldDuotone`) |
| `warning` | Banner Perlu Diperiksa / Peringatan OCR | Bold Duotone (`*BoldDuotone`) |
| `lock` | Periode Terkunci / Saldo Awal Terkunci | Bold Duotone (`*BoldDuotone`) |
| `empty-folder` | Ilustrasi *empty-state* (64–84 px) | Bold Duotone (`*BoldDuotone`) atau `sticker` |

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
    subgraph Desktop["Desktop (> 700 px) — Presisi Attio"]
        direction LR
        SB["Sidebar (232 px, #FAFAFA)<br/>Workspace + Collapse<br/>Search (⌘K) + Pintasan Pindai<br/>⌄ Menu Utama & ⌄ Pengelolaan<br/>Tooltip: Buka halaman X [G] lalu [K]<br/>Status Periode + Preferensi Ikon + Profil"]
        subgraph MainD["Kanvas Kerja (#FFFFFF)"]
            HD["Baris 1 (44 px): Ikon & Judul · Peran · Tema · ?"]
            VB["Baris 2 (44 px): View Select ⌄ · Pengaturan tampilan ⌄ | Pindai · + Tambah (Biru)"]
            FB["Baris 3 (40 px): ⇅ Urut: Tanggal, ID · ⏣ Filter Akun · Periode"]
            CND["Grid Edge-to-Edge (Header Putih #FFFFFF)<br/>+ Sticky Bottom Summary Bar (36 px)"]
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

## 9. Aturan Desain Wajib v2.2 & Arsitektur UI-Kit

### 9.1 Larangan Karakter ASCII / Simbol Emoji sebagai Ikon UI
Dilarang menggunakan karakter teks/Unicode/emoji (`☀`, `◐`, `☰`, `×`, `⌄`, `‹`, `›`, `→`, `←`, dsb.) untuk elemen ikon atau tombol kontrol antarmuka. Gunakan kombinasi dua lapis ikon vektor:
1. **`<AppIcon>` (`@icons-d2/vue`, default `sticker` / `solar` Bold Duotone / `vadivam` / `pixelarticons`)** untuk ikon fitur utama: navigasi sidebar, kartu KPI, status domain, dan ilustrasi *empty state*.
2. **`lucide-vue-next`** untuk ikon mikro kontrol UI: panah navigasi/paginasi (`ChevronLeft`, `ChevronRight`, `ChevronDown`), tutup modal (`X`), tema (`Sun`, `Moon`), centang (`Check`), spinner loading (`Loader2`), pencarian (`Search`), dan ikon alert (`Info`, `CheckCircle2`, `AlertTriangle`, `AlertCircle`).

### 9.2 Pembatasan Ketat `font-mono`
Hindari penggunaan `font-mono` berlebihan agar tampilan tetap tenang, rapi, dan selaras dengan gaya **Attio**.
- Gunakan **`font-sans tabular-nums`** untuk seluruh angka, nominal Rupiah, tanggal, periode (`2026-12`), ID, nomor bukti (`BKM-2612-001`), dan label/badge aksi.
- Batasi `font-mono` **hanya** untuk blok kode/JSON diff (`<pre>`) dan chip pintasan keyboard (`<UiKbd>`).

### 9.3 Arsitektur UI-Kit (`resources/js/components/ui/`)
Seluruh komponen reusable UI-Kit dikelompokkan dalam 6 kategori di bawah `resources/js/components/ui/` (huruf kecil agar konsisten dengan struktur starter kit dan aman di Linux *case-sensitive*):
- **`Primitives/`**: `Button` (alias `UiButton`), `Card` (`UiCard`), `Separator` (`UiDivider`), `Accordion`, `CopyButton`, `ResizableSplitPane`, `PrintableSheet` (`@media print`), `UiKbd`
- **`Forms/`**: `Input` (`UiInput`), `Textarea` (`UiTextarea`), `CurrencyInput`, `JournalEntryMatrix`, `FilterBar`, `Checkbox` (`UiCheckbox`), `RadioGroup`, `Switch` (`UiSwitch`), `Slider`, `PinInput`, `Combobox`, `MultiSelect`, `DatePicker`, `DateRangePicker`, `FileUploader`, `EditableText`, `UiSelect`
- **`Overlays/`**: `Modal` (`UiModal`), `AlertDialog`, `Drawer` (`UiDrawer`), `DropdownMenu`, `ContextMenu`, `Popover` (`UiPopover`), `Tooltip` (`UiTooltip`), `BulkActionBar` — seluruhnya memakai `<Teleport to="body">`
- **`Navigation/`**: `Tabs` (`UiTabs`, indikator bergeser mulus), `Breadcrumb` (`UiBreadcrumb`, ringkas `...` otomatis), `CommandPalette` (`Ctrl+K` / `Cmd+K`), `FiscalPeriodSelector`, `Stepper` (4 status), `UiPagination`, `UiCommandTrigger`
- **`DataDisplay/`**: `AccountingNumber`, `FinancialStatementTable`, `DocumentStamp`, `Badge` (`UiBadge`), `Tag`, `Avatar`, `AvatarGroup`, `StatCard` (KPI + sparkline SVG), `DataTable` (sort, search, bulk select, skeleton, empty state, paginasi Inertia), `ExpandableDataTable` (accordion row + sticky actions), `AuditDiffViewer`, `TreeView` (checkbox bertingkat), `Timeline` (alias `UiTimeline`), `SortableList` (HTML5 DnD), `UiTable`, `UiEmptyState`
- **`Feedback/`**: `ApprovalBanner`, `UiAlert`, `Toast` (`UiToast` + `useToast()` antrean & progress bar), `UiSkeleton`, `UiProgress`
- **`Ecommerce/`**: `VariantMatrixSelector`, `ProductGalleryZoom` (hover zoom + Lightbox), `QuantityStepper`, `CartDrawer` (promo & subtotal), `OrderTrackingStepper`, `StarRatingInput`, `RatingSummary`, `QuickPosGrid` (POS + shortcut keyboard)
- **`ProjectManagement/`**: `KanbanBoard` (HTML5 DnD + quick-add), `GanttTimelineLite` (Today marker + progress), `PriorityBadge` & `StatusPill` (inline switcher), `AssigneeSelector`, `ChecklistProgress`, `CommentThread` (nested replies + reactions)
- **`Booking/`**: `TimeSlotPicker` (Pagi/Siang/Sore), `WeeklyScheduleGrid` (popover detail), `AvailabilityHeatmap` (kapasitas kalender bulanan), `GuestCounterPopover` (aturan min/max kapasitas)
- **`CmsSaas/`**: `MediaLibraryModal` (Grid/List + detail metadata), `PermissionMatrix` (checkbox indeterminate baris & kolom), `KeyValueEditor` (toggle sensor nilai rahasia), `ApiKeyGeneratorCard` (mask/reveal + konfirmasi revoke), `DangerZoneCard` (ketik teks konfirmasi)
- **Composable Helpers (`resources/js/composables/`)**: `useClickOutside`, `useEscapeKey`, `useFocusTrap`, `useFloatingPosition`, `useToast`

Central barrel export tersedia di `resources/js/components/ui/kit.ts`. Aturan wajib pemakaian UI-Kit dicatat di [AGENTS.md](../AGENTS.md) dan [.cursorrules](../.cursorrules).

### 9.4 Halaman Sandbox / Kitchen Sink (`/ui-kit`)
Rute `/ui-kit` (khusus `APP_ENV=local`, otomatis `404` di produksi) merender `resources/js/pages/dev/UiKit.vue` untuk memajang seluruh token desain dan menguji semua komponen UI-Kit (Fase 1–10: 10 kategori lengkap) dalam seluruh state (`default`, `hover`, `focus`, `disabled`, `loading`, `error`).

---

## 10. Atribusi Lisensi Ikon & Font

- **withicons Sticker** oleh Evergrow — MIT (`@icons-d2/vue/sticker`).
- **Solar** oleh 480 Design — **CC BY 4.0** (`@icons-d2/vue`, atribusi wajib ditampilkan di aplikasi/dokumentasi saat paket Solar tersedia).
- **Vadivam** oleh Praveen Juge — MIT (`@icons-d2/vue/vadivam`).
- **Pixelarticons** oleh Gerrit Halfmann — MIT (`@icons-d2/vue/pixelarticons`).
- **Inter** — Google Fonts (OFL 1.1).
