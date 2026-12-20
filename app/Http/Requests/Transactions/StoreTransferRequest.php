<?php

namespace App\Http\Requests\Transactions;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Transaction::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'trx_date' => ['required', 'date_format:Y-m-d'],
            'from_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'to_account_id' => ['required', 'integer', 'exists:accounts,id', 'different:from_account_id'],
            'fund_source_id' => ['required', 'integer', 'exists:fund_sources,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:500'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'confirm_negative_cash' => ['sometimes', 'boolean'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_account_id.required' => 'Akun asal transfer wajib dipilih.',
            'to_account_id.required' => 'Akun tujuan transfer wajib dipilih.',
            'to_account_id.different' => 'Akun tujuan tidak boleh sama dengan akun asal transfer.',
            'fund_source_id.required' => 'Sumber dana wajib dipilih untuk setiap transaksi (BR-10).',
            'amount.min' => 'Nominal transfer harus lebih dari 0 Rupiah (BR-01).',
            'amount.integer' => 'Nominal transfer harus berupa bilangan bulat Rupiah tanpa desimal (BR-01).',
            'trx_date.date_format' => 'Format tanggal transfer harus YYYY-MM-DD.',
        ];
    }
}
