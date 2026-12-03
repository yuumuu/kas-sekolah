<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'category_id' => Category::factory()->expense(),
            'fund_source_id' => FundSource::factory(),
            'type' => 'out',
            'trx_date' => now()->format('Y-m-d'),
            'amount' => 50000,
            'description' => fake()->sentence(4),
            'counterparty' => fake()->company(),
            'reference_no' => 'BKK-'.fake()->numerify('####-###'),
            'status' => 'posted',
            'source' => 'manual',
            'created_by' => User::factory()->bendahara(),
        ];
    }

    public function voided(string $reason = 'Dibatalkan untuk pengujian'): static
    {
        return $this->state(fn () => [
            'status' => 'void',
            'void_reason' => $reason,
            'voided_at' => now(),
        ]);
    }
}
