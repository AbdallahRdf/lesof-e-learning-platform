<?php

namespace Database\Factories;

use App\Models\CourseFinalTest;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'test_id' => CourseFinalTest::factory(),
            'question_text' => fake()->sentence(),
            'weight' => fake()->numberBetween(1, 5),
            'order_index' => fake()->numberBetween(0, 30),
        ];
    }
}
