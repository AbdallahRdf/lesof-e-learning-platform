<?php

namespace Database\Factories;

use App\Enums\AccessRevocationReason;
use App\Enums\AccessSource;
use App\Models\Contest;
use App\Models\ContestAccess;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContestAccess>
 */
class ContestAccessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fake()->uuid(),
            'contest_id' => Contest::factory(),
            'source' => AccessSource::ADMIN_MANUAL,
            'source_reference_id' => fake()->uuid(),
            'granted_at' => now(),
        ];
    }

    public function payment(): static
    {
        return $this->state(fn(array $attributes) => [
            'source' => AccessSource::PAYMENT,
            'source_reference_id' => fake()->uuid(),
        ]);
    }

    public function adminManual(): static
    {
        return $this->state(fn(array $attributes) => [
            'source' => AccessSource::ADMIN_MANUAL,
            'source_reference_id' => fake()->uuid(),
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn(array $attributes) => [
            'revoked_at' => now(),
            'revocation_reason' => AccessRevocationReason::ADMIN_REVOKED,
            'revoked_by' => fake()->uuid(),
            'deleted_at' => now(),
        ]);
    }
}
