<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Rekening Sekolah', 'Kas Tunai', 'Kas Kegiatan']),
            'type' => AccountType::Bank,
            'opening_balance' => 0,
            'opening_date' => now()->startOfYear()->format('Y-m-d'),
            'is_active' => true,
        ];
    }

    public function cash(): static
    {
        return $this->state(fn () => [
            'name' => 'Kas Tunai',
            'type' => AccountType::Cash,
        ]);
    }
}
