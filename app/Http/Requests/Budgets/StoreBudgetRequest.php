<?php

namespace App\Http\Requests\Budgets;

use App\Enums\BudgetPeriodType;
use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Budget::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $periodType = $this->input('period_type');
        $periodRegex = $periodType === BudgetPeriodType::Yearly->value
            ? '/^\d{4}$/'
            : '/^\d{4}-(0[1-9]|1[0-2])$/';

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'period_type' => ['required', Rule::enum(BudgetPeriodType::class)],
            'period_key' => ['required', 'string', "regex:{$periodRegex}"],
            'amount' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori pengeluaran wajib dipilih.',
            'period_key.regex' => 'Format periode tidak sesuai (YYYY-MM untuk bulanan, YYYY untuk tahunan).',
            'amount.min' => 'Nominal anggaran harus lebih dari 0 Rupiah (BR-01).',
            'amount.integer' => 'Nominal anggaran harus bilangan bulat Rupiah tanpa desimal (BR-01).',
        ];
    }
}
