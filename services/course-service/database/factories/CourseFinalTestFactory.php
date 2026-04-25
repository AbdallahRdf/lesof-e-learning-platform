<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseFinalTest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseFinalTest>
 */
class CourseFinalTestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'duration' => fake()->numberBetween(30, 180),
            'passing_score' => fake()->numberBetween(50, 100),
        ];
    }
}
