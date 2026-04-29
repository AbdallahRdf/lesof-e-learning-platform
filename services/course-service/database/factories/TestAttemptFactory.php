<?php

namespace Database\Factories;

use App\Enums\AttemptStatus;
use App\Models\CourseFinalTest;
use App\Models\Enrollment;
use App\Models\TestAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestAttempt>
 */
class TestAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'test_id' => CourseFinalTest::factory(),
            'status' => AttemptStatus::IN_PROGRESS,
            'started_at' => now()
        ];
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
