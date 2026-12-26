<?php

namespace App\Services\Ocr;

use App\Enums\ReceiptType;
use App\Models\AppSetting;
use App\Services\Ocr\Contracts\OcrProvider;
use App\Services\Ocr\Exceptions\OcrProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * ADR-005, NFR-02, NFR-05: Penyedia OCR multimodal berbasis Gemini REST API.
 * Hanya mengirim gambar kuitansi (tanpa identitas pengguna atau sekolah).
 */
class GeminiOcrProvider implements OcrProvider
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
Anda adalah mesin ekstraksi data kuitansi keuangan sekolah berbahasa Indonesia.
Seluruh gambar yang dikirim (1 sampai 5 foto berurutan) adalah bagian dari SATU kuitansi atau nota transaksi yang sama (bisa berupa foto bersambung kuitansi panjang).
Aturan ketat:
1. Jangan menghitung ganda item atau subtotal yang tumpang tindih antar foto sambungan. Ambil hanya SATU nilai total akhir yang harus dibayar.
2. Ekstrak `date` dalam format `YYYY-MM-DD` (atau null jika tidak terbaca).
3. Ekstrak `total` sebagai bilangan bulat Rupiah tanpa titik, koma, atau desimal (atau null jika tidak terbaca).
4. Ekstrak `vendor` sebagai nama toko, penyedia, atau penerima pembayaran (atau null jika tidak terbaca).
5. Tentukan `receipt_type`: salah satu dari `struk`, `nota_cetak`, `tulis_tangan`, `bukti_transfer`, atau `lainnya`.
6. Set `is_handwritten` bernilai true jika kuitansi ditulis tangan (sebagian besar nominal/uraian tulisan tangan).
7. Set `has_receipt_keywords` bernilai true jika dokumen memuat kata kunci bukti pembayaran seperti total, tunai, jumlah, subtotal, bayar, nominal, transfer, lunas, nota, kuitansi, atau struk.
8. Berikan skor keyakinan 0.0 sampai 1.0 untuk `confidence.date`, `confidence.total`, dan `confidence.vendor`.
9. Ekstrak `items` berupa daftar objek `{name, qty, unit_price, subtotal}` dalam Rupiah bulat (kosong `[]` bila tidak terbaca; jangan menggandakan item yang tumpang tindih antar foto sambungan).
10. Ekstrak `subtotal` (jumlah harga sebelum diskon/pajak), `discount` (angka positif besaran diskon/potongan, atau null), dan `tax` (PPN/PB1/pajak, atau null) dalam Rupiah bulat.
11. Sertakan transkripsi singkat yang relevan pada `raw_text` dan catatan kehati-hatian (bila buram/terpotong/ambigu) pada `notes`.
Kembalikan HANYA objek JSON sesuai skema.
PROMPT;

    /**
     * @param  array<int, string>  $imagePaths
     */
    public function extract(array $imagePaths): OcrResult
    {
        $setting = AppSetting::query()->first();
        $apiKey = $setting ? $setting->effectiveGeminiApiKey() : trim((string) config('ocr.gemini.api_key', ''));
        if ($apiKey === '') {
            throw new OcrProviderException('API key Gemini belum dikonfigurasi. Hubungi administrator sistem atau gunakan input manual.');
        }

        $photoCount = count($imagePaths);
        if ($photoCount < 1 || $photoCount > 5) {
            throw new OcrProviderException('Jumlah foto pindai OCR harus antara 1 sampai 5 lembar.');
        }

        $model = $setting ? $setting->effectiveGeminiModel() : trim((string) config('ocr.gemini.model', 'gemini-2.5-flash'));
        if ($model === '') {
            $model = 'gemini-2.5-flash';
        }
        if (preg_match('/^[a-zA-Z0-9._-]+$/', $model) !== 1 || str_contains($model, '..')) {
            throw new OcrProviderException('Nama model Gemini tidak valid.');
        }

        $timeout = $setting ? $setting->effectiveGeminiTimeout() : min(25, max(5, (int) config('ocr.gemini.timeout', 25)));
        $endpoint = rtrim((string) config('ocr.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models'), '/');
        $url = "{$endpoint}/{$model}:generateContent";

        // Susun parts: prompt statis + gambar kuitansi saja (NFR-05: tanpa identitas pengguna/sekolah).
        $parts = [
            ['text' => self::SYSTEM_PROMPT],
        ];

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($imagePaths as $path) {
            if (! is_file($path) || ! is_readable($path)) {
                throw new OcrProviderException('Salah satu berkas foto kuitansi tidak dapat dibaca di server.');
            }

            $binary = file_get_contents($path);
            if ($binary === false || $binary === '') {
                throw new OcrProviderException('Salah satu berkas foto kuitansi kosong atau rusak.');
            }

            $mime = (string) $finfo->file($path);
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new OcrProviderException('Format berkas foto tidak didukung untuk pemrosesan Gemini OCR.');
            }

            $parts[] = [
                'inline_data' => [
                    'mime_type' => $mime,
                    'data' => base64_encode($binary),
                ],
            ];
        }

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => $parts,
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
                'responseSchema' => $this->responseSchema(),
            ],
        ];

        try {
            $response = Http::connectTimeout(5)
                ->timeout($timeout)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->acceptJson()
                ->post($url, $payload);
        } catch (ConnectionException) {
            throw new OcrProviderException('Koneksi ke layanan Gemini OCR terputus atau melampaui batas waktu. Anda tetap dapat mengisi transaksi secara manual.');
        }

        if ($response->failed()) {
            $status = $response->status();
            $message = match (true) {
                $status === 401 || $status === 403 => 'Akses ke layanan Gemini OCR ditolak. Periksa konfigurasi API key di server.',
                $status === 429 => 'Batas kuota permintaan Gemini OCR sementara tercapai. Coba lagi nanti atau isi secara manual.',
                $status >= 500 => 'Layanan Gemini OCR sedang mengalami gangguan sementara. Silakan isi transaksi secara manual.',
                default => "Permintaan Gemini OCR gagal (HTTP {$status}). Silakan isi transaksi secara manual.",
            };

            throw new OcrProviderException($message);
        }

        $rawContent = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($rawContent) || trim($rawContent) === '') {
            throw new OcrProviderException('Respons layanan Gemini OCR kosong atau tidak terbaca. Silakan isi transaksi secara manual.');
        }

        $decoded = json_decode($rawContent, true);
        if (! is_array($decoded)) {
            throw new OcrProviderException('Format JSON hasil Gemini OCR tidak valid. Silakan isi transaksi secara manual.');
        }

        $receiptType = null;
        if (isset($decoded['receipt_type']) && is_string($decoded['receipt_type'])) {
            $receiptType = ReceiptType::tryFrom($decoded['receipt_type']);
        }

        $rawConfidence = is_array($decoded['confidence'] ?? null) ? $decoded['confidence'] : [];
        $rawItems = is_array($decoded['items'] ?? null) ? $decoded['items'] : [];

        return new OcrResult(
            date: isset($decoded['date']) && is_string($decoded['date']) ? $decoded['date'] : null,
            total: isset($decoded['total']) && is_numeric($decoded['total']) ? (int) round((float) $decoded['total']) : null,
            vendor: isset($decoded['vendor']) && is_string($decoded['vendor']) ? $decoded['vendor'] : null,
            receiptType: $receiptType,
            isHandwritten: (bool) ($decoded['is_handwritten'] ?? false),
            hasReceiptKeywords: (bool) ($decoded['has_receipt_keywords'] ?? false),
            rawText: isset($decoded['raw_text']) && is_string($decoded['raw_text']) ? $decoded['raw_text'] : null,
            confidence: [
                'date' => is_numeric($rawConfidence['date'] ?? null) ? (float) $rawConfidence['date'] : 0.0,
                'total' => is_numeric($rawConfidence['total'] ?? null) ? (float) $rawConfidence['total'] : 0.0,
                'vendor' => is_numeric($rawConfidence['vendor'] ?? null) ? (float) $rawConfidence['vendor'] : 0.0,
            ],
            engine: 'gemini',
            engineVersion: $model,
            items: $rawItems,
            rawDate: isset($decoded['date']) && is_string($decoded['date']) ? $decoded['date'] : null,
            rawTotal: $decoded['total'] ?? null,
            notes: isset($decoded['notes']) && is_string($decoded['notes']) ? $decoded['notes'] : null,
            subtotal: isset($decoded['subtotal']) && is_numeric($decoded['subtotal']) ? (int) round((float) $decoded['subtotal']) : null,
            discount: isset($decoded['discount']) && is_numeric($decoded['discount']) ? (int) round((float) $decoded['discount']) : null,
            tax: isset($decoded['tax']) && is_numeric($decoded['tax']) ? (int) round((float) $decoded['tax']) : null,
            rawSubtotal: $decoded['subtotal'] ?? null,
            rawDiscount: $decoded['discount'] ?? null,
            rawTax: $decoded['tax'] ?? null,
        );
    }

    public function engineName(): string
    {
        return 'gemini';
    }

    /**
     * Skema JSON ketat untuk responseSchema Gemini API.
     *
     * @return array<string, mixed>
     */
    private function responseSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'date' => ['type' => 'STRING', 'nullable' => true],
                'total' => ['type' => 'INTEGER', 'nullable' => true],
                'vendor' => ['type' => 'STRING', 'nullable' => true],
                'subtotal' => ['type' => 'INTEGER', 'nullable' => true],
                'discount' => ['type' => 'INTEGER', 'nullable' => true],
                'tax' => ['type' => 'INTEGER', 'nullable' => true],
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'name' => ['type' => 'STRING'],
                            'qty' => ['type' => 'NUMBER', 'nullable' => true],
                            'unit_price' => ['type' => 'INTEGER', 'nullable' => true],
                            'subtotal' => ['type' => 'INTEGER', 'nullable' => true],
                        ],
                        'required' => ['name'],
                    ],
                ],
                'receipt_type' => [
                    'type' => 'STRING',
                    'enum' => ['struk', 'nota_cetak', 'tulis_tangan', 'bukti_transfer', 'lainnya'],
                ],
                'is_handwritten' => ['type' => 'BOOLEAN'],
                'has_receipt_keywords' => ['type' => 'BOOLEAN'],
                'raw_text' => ['type' => 'STRING', 'nullable' => true],
                'notes' => ['type' => 'STRING', 'nullable' => true],
                'confidence' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'date' => ['type' => 'NUMBER'],
                        'total' => ['type' => 'NUMBER'],
                        'vendor' => ['type' => 'NUMBER'],
                    ],
                    'required' => ['date', 'total', 'vendor'],
                ],
            ],
            'required' => [
                'date',
                'total',
                'vendor',
                'receipt_type',
                'is_handwritten',
                'has_receipt_keywords',
                'confidence',
            ],
        ];
    }
}
