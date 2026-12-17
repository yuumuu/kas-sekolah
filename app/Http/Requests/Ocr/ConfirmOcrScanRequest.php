<?php

namespace App\Http\Requests\Ocr;

use App\Enums\ReceiptType;
use App\Models\OcrScan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ConfirmOcrScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var OcrScan|null $scan */
        $scan = $this->route('ocrScan');

        return $scan !== null && Gate::allows('confirm', $scan);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'verified_checkbox' => ['required', 'accepted'],
            'trx_date' => ['required', 'date_format:Y-m-d'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'fund_source_id' => ['required', 'integer', 'exists:fund_sources,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:500'],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'receipt_type' => ['nullable', Rule::enum(ReceiptType::class)],
            'confirm_negative_cash' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verified_checkbox.required' => 'Anda wajib mencentang konfirmasi kecocokan draf dengan bukti sebelum menyimpan (FR-OCR-08).',
            'verified_checkbox.accepted' => 'Anda wajib mencentang konfirmasi kecocokan draf dengan bukti sebelum menyimpan (FR-OCR-08).',
            'amount.min' => 'Nominal transaksi harus lebih dari 0 Rupiah (BR-01).',
            'amount.integer' => 'Nominal transaksi harus berupa bilangan bulat Rupiah tanpa desimal (BR-01).',
            'fund_source_id.required' => 'Sumber dana wajib dipilih untuk setiap transaksi (BR-10).',
            'trx_date.date_format' => 'Format tanggal transaksi harus YYYY-MM-DD.',
        ];
    }
}
