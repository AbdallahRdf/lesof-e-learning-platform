<?php

namespace Database\Factories;

use App\Enums\EnrollmentType;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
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
            'course_id' => Course::factory(),
            'enrolled_at' => now(),
            'enrollment_type' => EnrollmentType::FULL
        ];
    }

    public function trial(): static
    {
        return $this->state(fn(array $attributes) => [
            'enrollment_type' => EnrollmentType::TRIAL,
        ]);
    }

    public function full(): static
    {
        return $this->state(fn(array $attributes) => [
            'enrollment_type' => EnrollmentType::FULL,
        ]);
    }
}
