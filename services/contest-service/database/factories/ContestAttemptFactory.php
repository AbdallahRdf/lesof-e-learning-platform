<?php

namespace Database\Factories;

use App\Enums\AttemptStatus;
use App\Enums\AttemptType;
use App\Models\Contest;
use App\Models\ContestAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContestAttempt>
 */
class ContestAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contest_id' => Contest::factory(),
            'user_id' => fake()->uuid(),
            'attempt_type' => fake()->randomElement(AttemptType::cases()),
            'score' => fake()->numberBetween(0, 100),
            'status' => fake()->randomElement(AttemptStatus::cases()),
            'started_at' => now()
        ];
    }

    public function fullAttemptType(): static
    {
        return $this->state(fn(array $attributes) => [
            'attempt_type' => AttemptType::FULL
        ]);
    }

    public function trialAttemptType(): static
    {
        return $this->state(fn(array $attributes) => [
            'attempt_type' => AttemptType::TRIAL
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => AttemptStatus::IN_PROGRESS,
            'started_at' => now()
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => AttemptStatus::COMPLETED,
            'completed_at' => now()
        ]);
    }

    public function autoSubmitted(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => AttemptStatus::AUTO_SUBMITTED,
            'completed_at' => now()
        ]);
    }

    public function abandoned(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => AttemptStatus::ABANDONED,
            'completed_at' => now()
        ]);
    }
}
