# ADR-006: Sistem Desain Institutional Crisp, Mode Tema Hybrid, dan Ikonografi `@icons-d2/vue`

- **Status**: Diterima
- **Tanggal**: 25 Desember 2026
- **Terkait**: [PRD.md](../artifacts/PRD.md), [SRS.md](../artifacts/SRS.md) (`NFR-09`, `NFR-10`, `NFR-11`, `NFR-14`, `FR-RPT-04`), [design.md](../design.md), [design-mockup.html](../design-mockup.html)

## Konteks

Buku Kas Sekolah akan digunakan oleh bendahara sekolah non-teknis (sering menggunakan ponsel Android untuk memotret kuitansi) dan pembaca seperti kepala sekolah/yayasan (sering meninjau tabel buku kas dan laporan bulanan di desktop atau kertas cetak). Aplikasi membutuhkan identitas visual yang tenang, kontras tinggi (WCAG 2.1 AA), mudah dibaca untuk deretan angka Rupiah, serta konsisten sebelum scaffolding antarmuka Milestone 1 dimulai.

## Keputusan

1. **Estetika & Palet Warna (*Institutional Crisp*)**
   Latar netral terang dengan aksen primer Emerald/Teal tua (`#047857` / `#0F766E`), didukung warna semantik tegas untuk Kas Masuk (hijau), Kas Keluar (merah rose), Peringatan/OCR Ragu (amber), Error/Blokir (merah), dan transaksi `void` (slate dicoret).
2. **Mode Terang Default + Toggle Dark Mode + Forced-Light Print**
   Mode Terang menjadi standar awal, dengan tombol pindah ke Mode Gelap yang disimpan di `localStorage` (`kas_theme`). Pada `@media print`, seluruh token warna wajib dipaksa kembali ke Mode Terang agar cetak laporan selalu tajam.
3. **Kerapatan Hybrid (*Comfortable* + *Compact*)**
   Form, kartu ringkasan, navigasi, dan seluruh tampilan mobile (`≤ 700 px`) selalu memakai kerapatan *Comfortable* (target sentuh `≥ 44×44 px`). Tabel buku kas desktop (`> 700 px`) default memakai mode *Compact* ala spreadsheet (`tabular-nums`, angka rata kanan) dengan tombol toggle `Padat / Nyaman` yang disimpan di `localStorage` (`kas_table_density`).
4. **Ikonografi dari `icons.d2studio.dev` (`@icons-d2/vue`)**
   - **Solar Linear** untuk navigasi, tombol aksi, filter, dan aksi tabel.
   - **Solar Bold Duotone** untuk 4 kartu ringkasan KPI Dashboard, banner peringatan/status, dan ikon header.
   - **withicons Sticker** (multicolor) eksklusif untuk ilustrasi *empty-state*.
5. **Dokumentasi & Mockup Pra-M1**
   Sistem desain dikunci lebih dahulu lewat `docs/design.md` dan `docs/design-mockup.html` (HTML/CSS/JS mandiri) untuk ditinjau langsung di browser sebelum Milestone 1 dimulai.

## Konsekuensi

- **Positif**:
  - Konsistensi token warna, tipografi (`Plus Jakarta Sans` + `Inter` + `tabular-nums`), dan ikon sejak commit pertama Milestone 1.
  - Pengalaman ponsel untuk bendahara tetap nyaman sementara tabel desktop tetap padat seperti spreadsheet.
  - Paket `@icons-d2/vue` bersifat ESM *tree-shakeable* sehingga ukuran bundle Vite tetap kecil untuk deployment *shared hosting*.
- **Trade-off & Kewajiban**:
  - **Solar** berlisensi **CC BY 4.0**, sehingga aplikasi dan dokumentasi wajib mencantumkan atribusi ke 480 Design (berbeda dari withicons Sticker yang berlisensi MIT).
  - Nama ekspor ikon pada `@icons-d2/vue` perlu diverifikasi dari `manifest.json` saat instalasi npm pada Milestone 1.
  - Dark Mode mengharuskan pengujian kontras WCAG 2.1 AA ganda (terang & gelap) pada setiap komponen baru.
