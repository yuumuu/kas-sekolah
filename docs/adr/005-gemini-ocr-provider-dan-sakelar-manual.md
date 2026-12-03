# ADR-005: Gemini API di Balik `OcrProvider` & Sakelar Manual

- **Status**: Diterima
- **Tanggal**: 25 Desember 2026
- **Terkait**: [PRD.md](../artifacts/PRD.md) (Bagian 10, 12 #2), [SRS.md](../artifacts/SRS.md) (Bagian 3.2, 7.3, `FR-OCR-15`, `NFR-05`, T2, T4)

## Konteks
Kuitansi di lapangan mencakup beragam format (struk, nota cetak, tulis tangan, bukti transfer) dan kuitansi panjang dapat difoto bersambung hingga 5 lembar. Menjalankan model OCR lokal (Tesseract/YOLO) di *shared hosting* tidak realistis, sedangkan pengiriman gambar ke layanan cloud memerlukan persetujuan tertulis dari sekolah/yayasan.

## Keputusan
1. Mengabstraksikan OCR di belakang antarmuka **`OcrProvider::extract(array $imagePaths): OcrResult`** dengan tiga implementasi:
   - `GeminiOcrProvider`: mengirim 1–5 gambar dalam **1 panggilan REST multimodal** dengan *structured JSON output* (`responseSchema`). Nama model dibaca dari `config('ocr.gemini.model')` (default `gemini-2.5-flash`, **tidak di-hardcode**), timeout maksimal 25 detik, dan hanya mengirim gambar tanpa identitas pengguna.
   - `ManualOcrProvider`: tidak mengirim data keluar server; dipakai otomatis ketika sakelar `app_settings.ocr_enabled = false` (`FR-OCR-15`).
   - `FakeOcrProvider`: hasil deterministik untuk pengujian otomatis & development lokal tanpa API key.
2. Pada **`DatabaseSeeder` produksi**, `ocr_enabled` bawaan bernilai **`false`** sampai sekolah menyetujui pengiriman gambar ke Gemini API (tier berbayar disarankan untuk kepatuhan privasi).
3. Setiap hasil OCR selalu berstatus draf dan **wajib diverifikasi bendahara** (`FR-OCR-08`) sebelum membentuk transaksi.

## Konsekuensi
- Penyedia OCR atau nama model dapat diganti hanya lewat konfigurasi tanpa mengubah logika bisnis.
- Seluruh alur pencatatan bukti kuitansi tetap berfungsi 100% walaupun OCR dimatikan atau API sedang gangguan.
