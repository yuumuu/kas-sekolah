# ADR-006: Sistem Desain Gaya Attio dan Paket Ikon Dinamis (Default Sticker)

- **Status**: Diterima (Revisi v2 — 25 Desember 2026)
- **Tanggal**: 25 Desember 2026
- **Terkait**: [style.md](../style.md), [PRD.md](../artifacts/PRD.md), [SRS.md](../artifacts/SRS.md) (`NFR-09`, `NFR-10`, `NFR-11`, `NFR-14`, `FR-RPT-04`), [design.md](../design.md), [design-mockup.html](../design-mockup.html)

## Konteks

Setelah peninjauan mockup versi pertama, pengguna memilih gaya visual **Attio** sebagaimana dicatat di [style.md](../style.md) (*Attio Companies table view with keyboard shortcut tooltip*) agar ruang kerja terasa lebih bersih, tenang, presisi, dan bebas efek *"boxes within boxes"*. Pengguna juga meminta **ikon Sticker (`@icons-d2/vue/sticker`) sebagai default**, namun tetap dapat mengganti preferensi ikon ke **Solar** atau set lain yang tersedia (`vadivam`, `pixelarticons`).

## Keputusan

1. **Estetika *Quiet Precision Workspace* (Gaya Attio)**
   - Kanvas putih bersih (`#FFFFFF`) dipisahkan dari sidebar abu-abu sangat halus (`#FBFBFC`) dengan garis *hairline* `1px` (`#E6E8EC`), tanpa kartu bertumpuk berat.
   - Tipografi utama memakai **`Inter`** (bobot `400 / 500 / 600`) dengan **`tabular-nums`** wajib pada seluruh angka Rupiah dan tanggal.
   - Tabel Buku Kas, Kas Masuk, dan Kas Keluar bergaya *Attio Companies*: membentang penuh (*edge-to-edge*), *rich pill cells* untuk kategori & sumber dana, titik indikator warna akun, hover halus, dan toggle kerapatan `Padat / Nyaman` (`kas_table_density`).
   - Tooltip pintasan keyboard bergaya Attio pada navigasi sidebar (mis. `Buku Kas` `[G]` `[B]`) plus pemicu `⌘K`.
2. **Mode Terang Default + Toggle Dark Mode + Forced-Light Print**
   - Mode Gelap memakai netral pekat `#0D0E10` / `#111316` dengan hairline `#23272E` (`kas_theme`).
   - Saat dicetak (`@media print`), seluruh token wajib kembali ke Mode Terang (`FR-RPT-04`).
3. **Ikonografi Dinamis via `<AppIcon>` + `useIconPack()`**
   - Default **`kas_icon_pack = 'sticker'`** (`@icons-d2/vue/sticker`, multicolor, lisensi MIT).
   - Pengguna dapat mengganti preferensi di aplikasi ke:
     - **`solar`** (`@icons-d2/vue`, Solar Linear & Bold Duotone, CC BY 4.0)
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
