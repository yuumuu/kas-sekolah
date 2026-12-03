# ADR-003: Antrean Database & Mode Eksekusi OCR Ganda (`queue` / `sync`)

- **Status**: Diterima
- **Tanggal**: 25 Desember 2026
- **Terkait**: [SRS.md](../artifacts/SRS.md) (`FR-OCR-03`, `NFR-02`, T1, T7)

## Konteks
Target deployment kemungkinan *shared hosting* tanpa Supervisor, tanpa proses *worker* permanen, dan tanpa Redis. Interval cron minimum *shared hosting* (T7) juga belum dipastikan.

## Keputusan
1. Menggunakan **driver antrean `database`** bawaan Laravel (dijalankan cron lewat `php artisan queue:work --stop-when-empty`).
2. Merancang `ProcessOcrScanJob` agar mendukung **2 mode eksekusi** melalui `config/ocr.php` (`OCR_EXECUTION_MODE`):
   - `queue` (**default**): job dimasukkan ke antrean database untuk diproses cron.
   - `sync`: job dipanggil langsung (*inline*) dengan indikator proses di UI bila interval cron hosting ternyata lebih dari 1 menit.
3. Timeout panggilan API eksternal (Gemini) dibatasi maksimal **25 detik** agar aman terhadap batas umum `max_execution_time = 30s` di *shared hosting*.

## Konsekuensi
- Tidak bergantung pada infrastruktur mahal (Redis/VPS) dan tetap fleksibel mengikuti spesifikasi hosting aktual.
- Pada mode `queue`, latensi OCR bergantung pada interval cron; pada mode `sync`, permintaan HTTP pengguna menunggu maksimal ~25 detik.
