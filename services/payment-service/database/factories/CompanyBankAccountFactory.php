<?php

namespace Database\Factories;

use App\Models\CompanyBankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyBankAccount>
 */
class CompanyBankAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bank_name' => $this->faker->company(),
            'account_holder' => $this->faker->name(),
            'iban' => $this->faker->iban('MA'),
            'swift_bic' => $this->faker->swiftBicNumber(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state([
            'is_active' => false,
        ]);
    }

    public function active(): static
    {
        return $this->state([
            'is_active' => true,
        ]);
    }
}
