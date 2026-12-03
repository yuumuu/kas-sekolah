<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Driver Penyedia OCR
    |--------------------------------------------------------------------------
    |
    | Pilihan: "gemini", "manual", atau "fake" (pengembangan & uji otomatis).
    | Saat app_settings.ocr_enabled bernilai false, aplikasi selalu memakai
    | ManualOcrProvider tanpa mengirim gambar ke luar server (FR-OCR-15).
    |
    */
    'driver' => env('OCR_DRIVER', 'fake'),

    /*
    |--------------------------------------------------------------------------
    | Mode Eksekusi OCR (T7 / FR-OCR-03)
    |--------------------------------------------------------------------------
    |
    | "queue" : lewat Laravel Queue driver database (dijalankan cron).
    | "sync"  : diproses langsung saat request berlangsung bila interval
    |           cron shared hosting lebih dari 1 menit.
    |
    */
    'execution_mode' => env('OCR_EXECUTION_MODE', 'queue'),

    /*
    |--------------------------------------------------------------------------
    | Ambang Keyakinan Field OCR (FR-OCR-05)
    |--------------------------------------------------------------------------
    */
    'confidence_threshold' => (float) env('OCR_CONFIDENCE_THRESHOLD', 0.75),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Gemini API (Model dibaca dari env, tidak di-hardcode)
    |--------------------------------------------------------------------------
    |
    | Timeout dibatasi maksimal 25 detik karena max_execution_time pada
    | shared hosting umumnya 30 detik.
    |
    */
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout' => min(25, max(5, (int) env('GEMINI_TIMEOUT', 25))),
        'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models'),
    ],
];
