# ADR-006: Sistem Desain Gaya Attio dan Paket Ikon Dinamis (Default Sticker)

- **Status**: Diterima (Revisi v2.1 — 25 Desember 2026)
- **Tanggal**: 25 Desember 2026
- **Terkait**: [style.md](../style.md), tangkapan layar *Attio Companies Table View*, [PRD.md](../artifacts/PRD.md), [SRS.md](../artifacts/SRS.md) (`NFR-09`, `NFR-10`, `NFR-11`, `NFR-14`, `FR-RPT-04`), [design.md](../design.md), [design-mockup.html](../design-mockup.html)

## Konteks

Setelah peninjauan mockup dan referensi visual langsung dari tangkapan layar **Attio Companies Table View**, pengguna menegaskan arah tampilan yang presisi: aksen tombol primer **Attio Blue (`#266DF0`)**, sidebar `#FAFAFA` dengan tooltip kapsul gelap `[G] lalu [K]`, **Header 3-Tingkat**, header tabel **putih bersih**, dan *sticky bottom summary bar*. Pengguna tetap mempertahankan **ikon Sticker (`@icons-d2/vue/sticker`) sebagai default**, dengan preferensi dinamis untuk mengganti ke **Solar**, **Vadivam**, atau **Pixelarticons**.

## Keputusan

1. **Estetika *Quiet Precision Workspace* (Presisi Attio)**
   - Kanvas putih bersih (`#FFFFFF`) dipisahkan dari sidebar abu-abu sangat halus (`#FAFAFA`) dengan garis *hairline* `1px` (`#E4E7EC`), tanpa kartu bertumpuk berat.
   - **Aksen primer & tautan menggunakan Attio Blue (`#266DF0` / `#1D5CD6`; dark `#3B82F6`)** untuk tombol aksi utama (`+ Tambah Transaksi`, `Masuk`, `Simpan ke Buku Kas`, `Cetak Laporan`) dan nomor bukti interaktif. Warna semantik keuangan tetap tegas (Emerald Kas Masuk, Rose Kas Keluar, Amber OCR Ragu, Red Error, Slate `void`).
   - Tipografi utama memakai **`Inter`** (bobot `400 / 500 / 600`) dengan **`tabular-nums`** wajib pada seluruh angka Rupiah dan tanggal.
   - **Header 3-Tingkat** pada halaman utama (judul → view & actions bar → sort & filter strip) di atas data grid *edge-to-edge* berheader putih bersih (`36 px`) dengan *sticky bottom summary bar* (`36 px`) dan toggle kerapatan `Padat / Nyaman` (`kas_table_density`).
   - Tooltip kapsul gelap (`#1F2124`) pada navigasi sidebar dengan format `"Buka halaman Buku Kas [G] lalu [B]"`, ditambah `Search` (`⌘ K`).
2. **Mode Terang Default + Toggle Dark Mode + Forced-Light Print**
   - Mode Gelap memakai netral pekat `#0D0E10` / `#111316` dengan hairline `#23272E` (`kas_theme`).
   - Saat dicetak (`@media print`), seluruh token wajib kembali ke Mode Terang (`FR-RPT-04`).
3. **Ikonografi Dinamis via `<AppIcon>` + `useIconPack()`**
   - Default **`kas_icon_pack = 'sticker'`** (`@icons-d2/vue/sticker`, multicolor, lisensi MIT).
   - Pengguna dapat mengganti preferensi di aplikasi ke:
     - **`solar`** (`@icons-d2/vue`, seluruhnya **Solar Bold Duotone** `*BoldDuotone`, CC BY 4.0)
     - **`vadivam`** (`@icons-d2/vue/vadivam`, garis tipis minimalis selaras Attio, MIT)
     - **`pixelarticons`** (`@icons-d2/vue/pixelarticons`, retro pixel, MIT)
   - Pemetaan dibatasi hanya pada ~20 ikon semantik terpilih agar *tree-shaking* Vite tetap optimal.

## Konsekuensi

- **Positif**:
  - Tampilan tabel keuangan sangat rapi, mudah dipindai, dan tidak melelahkan mata untuk bendahara maupun pembaca.
  - Ikon *Sticker* default memberi karakter ramah & mudah dibedakan oleh pengguna non-teknis di atas kanvas monokrom Attio, sementara pengguna yang menyukai tampilan minimalis murni dapat beralih ke *Vadivam* atau *Solar*.
- **Trade-off & Kewajiban**:
  - Karena paket **Solar** tetap disediakan sebagai opsi pengguna, atribusi ke **480 Design (CC BY 4.0)** tetap wajib dicantumkan di aplikasi dan dokumentasi.
  - Registry `<AppIcon>` menambah sedikit pemeliharaan saat menambah ikon baru (setiap ikon semantik harus dipetakan ke 4 set, atau *fallback* ke `sticker`).
  - Nama ekspor aktual di `@icons-d2/vue` perlu diverifikasi dari `manifest.json` saat instalasi npm pada Milestone 1.
