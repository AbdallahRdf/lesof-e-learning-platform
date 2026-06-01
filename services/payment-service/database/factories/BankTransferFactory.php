<?php

namespace Database\Factories;

use App\Models\BankTransfer;
use App\Models\CompanyBankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankTransfer>
 */
class BankTransferFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_bank_account_id' => CompanyBankAccount::factory(),
            'justification_path' => $this->faker->filePath(),
            'reference_number' => $this->faker->uuid(),
            'resolved_at' => null,
            'rejection_reason' => null,
            'resolved_by' => null,
        ];
    }

    public function resolved(): static
    {
        return $this->state([
            'resolved_at' => now(),
            'resolved_by' => $this->faker->uuid(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state([
            'resolved_at' => now(),
            'rejection_reason' => $this->faker->sentence(),
            'resolved_by' => $this->faker->uuid(),
        ]);
    }
}
