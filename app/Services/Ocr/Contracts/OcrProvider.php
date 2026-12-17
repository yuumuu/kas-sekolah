<?php

namespace App\Services\Ocr\Contracts;

use App\Services\Ocr\OcrResult;

/**
 * Kontrak tunggal penyedia OCR sehingga implementasi dapat ditukar lewat config (SRS Bagian 7.3).
 */
interface OcrProvider
{
    /**
     * Ekstrak data kuitansi dari 1 sampai 5 jalur berkas gambar lokal.
     *
     * @param  array<int, string>  $imagePaths
     */
    public function extract(array $imagePaths): OcrResult;

    public function engineName(): string;
}
