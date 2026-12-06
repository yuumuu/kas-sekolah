<?php

namespace App\Http\Requests\Transactions;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction && Gate::allows('update', $transaction);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'trx_date' => ['required', 'date_format:Y-m-d'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'fund_source_id' => ['required', 'integer', 'exists:fund_sources,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:500'],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'confirm_negative_cash' => ['sometimes', 'boolean'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.min' => 'Nominal transaksi harus lebih dari 0 Rupiah (BR-01).',
            'amount.integer' => 'Nominal transaksi harus berupa bilangan bulat Rupiah tanpa desimal (BR-01).',
            'fund_source_id.required' => 'Sumber dana wajib dipilih untuk setiap transaksi (BR-10).',
            'trx_date.date_format' => 'Format tanggal transaksi harus YYYY-MM-DD.',
        ];
    }
}
