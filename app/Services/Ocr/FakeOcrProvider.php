<?php

namespace App\Services\Ocr;

use App\Enums\ReceiptType;
use App\Services\Ocr\Contracts\OcrProvider;
use App\Services\Ocr\Exceptions\OcrProviderException;
use Carbon\CarbonImmutable;

/**
 * Penyedia OCR deterministik untuk pengembangan lokal & pengujian otomatis tanpa API key.
 */
class FakeOcrProvider implements OcrProvider
{
    /**
     * @param  array<int, string>  $imagePaths
     */
    public function extract(array $imagePaths): OcrResult
    {
        if ($imagePaths === []) {
            throw new OcrProviderException('Tidak ada foto kuitansi yang dapat diproses.');
        }

        $firstName = mb_strtolower(basename($imagePaths[0]));
        $today = CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d');

        if (str_contains($firstName, 'fail') || str_contains($firstName, 'error')) {
            throw new OcrProviderException('Simulasi kegagalan layanan OCR (FakeOcrProvider). Anda tetap dapat mengisi transaksi secara manual.');
        }

        if (str_contains($firstName, 'pajak') || str_contains($firstName, 'tax')) {
            return new OcrResult(
                date: $today,
                total: 210900,
                vendor: 'CV Nusantara Elektronik',
                receiptType: ReceiptType::NotaCetak,
                isHandwritten: false,
                hasReceiptKeywords: true,
                rawText: "CV NUSANTARA ELEKTRONIK\nMouse Wireless 2x75000\nKabel HDMI 2m 1x50000\nSubtotal Rp 200.000\nDiskon Rp 10.000\nPPN Rp 20.900\nTOTAL Rp 210.900",
                confidence: [
                    'date' => 0.93,
                    'total' => 0.95,
                    'vendor' => 0.91,
                ],
                engine: 'fake',
                engineVersion: '1.0',
                items: [
                    ['name' => 'Mouse Wireless', 'qty' => 2, 'unit_price' => 75000, 'subtotal' => 150000],
                    ['name' => 'Kabel HDMI 2m', 'qty' => 1, 'unit_price' => 50000, 'subtotal' => 50000],
                ],
                subtotal: 200000,
                discount: 10000,
                tax: 20900,
            );
        }

        if (str_contains($firstName, 'tulis') || str_contains($firstName, 'handwritten')) {
            return new OcrResult(
                date: $today,
                total: 85000,
                vendor: 'Warung Bu Sari',
                receiptType: ReceiptType::TulisTangan,
                isHandwritten: true,
                hasReceiptKeywords: false,
                rawText: 'Nota tulis tangan snack rapat',
                confidence: [
                    'date' => 0.62,
                    'total' => 0.58,
                    'vendor' => 0.55,
                ],
                engine: 'fake',
                engineVersion: '1.0',
                items: [
                    ['name' => 'Snack Kotak Rapat', 'qty' => 5, 'unit_price' => 17000, 'subtotal' => 85000],
                ],
                notes: 'Kuitansi terdeteksi tulis tangan. Periksa kembali angka dengan teliti.',
                subtotal: 85000,
            );
        }

        if (str_contains($firstName, 'lowconf')) {
            return new OcrResult(
                date: $today,
                total: 245000,
                vendor: 'Toko Buku Pelajar',
                receiptType: ReceiptType::NotaCetak,
                isHandwritten: false,
                hasReceiptKeywords: true,
                rawText: 'TOTAL Rp 245.000',
                confidence: [
                    'date' => 0.90,
                    'total' => 0.61,
                    'vendor' => 0.65,
                ],
                engine: 'fake',
                engineVersion: '1.0',
                notes: 'Beberapa field memiliki keyakinan rendah.',
            );
        }

        if (str_contains($firstName, 'nokeyword')) {
            return new OcrResult(
                date: $today,
                total: 120000,
                vendor: 'Dokumen Tanpa Kata Kunci',
                receiptType: ReceiptType::Lainnya,
                isHandwritten: false,
                hasReceiptKeywords: false,
                rawText: 'Catatan biasa tanpa keterangan pembayaran',
                confidence: [
                    'date' => 0.85,
                    'total' => 0.88,
                    'vendor' => 0.82,
                ],
                engine: 'fake',
                engineVersion: '1.0',
                notes: 'Dokumen tidak memuat kata kunci kuitansi standar.',
            );
        }

        $photoCount = count($imagePaths);

        return new OcrResult(
            date: $today,
            total: 150000,
            vendor: 'Toko ATK Harapan',
            receiptType: ReceiptType::Struk,
            isHandwritten: false,
            hasReceiptKeywords: true,
            rawText: "TOKO ATK HARAPAN\nTOTAL Rp 150.000\nTUNAI Rp 150.000\n({$photoCount} foto)",
            confidence: [
                'date' => 0.94,
                'total' => 0.96,
                'vendor' => 0.91,
            ],
            engine: 'fake',
            engineVersion: '1.0',
            items: [
                ['name' => 'Kertas HVS A4 70gr', 'qty' => 2, 'unit_price' => 55000, 'subtotal' => 110000],
                ['name' => 'Spidol Papan Tulis', 'qty' => 4, 'unit_price' => 12500, 'subtotal' => 50000],
            ],
            subtotal: 160000,
            discount: 10000,
            tax: 0,
        );
    }

    public function engineName(): string
    {
        return 'fake';
    }
}
