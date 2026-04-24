<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonProgress>
 */
class LessonProgressFactory extends Factory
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
            'lesson_id' => Lesson::factory(),
            'last_watched_second' => fake()->numberBetween(0, 500),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn(array $attributes) => [
            'completed_at' => now()->subSeconds(10),
        ]);
    }
}
