<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Contest;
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
            'contest_id' => Contest::factory(),
            'question_text' => fake()->sentence(),
            'is_trial_available' => fake()->boolean(30),
            'weight' => fake()->numberBetween(1, 5),
            'order_index' => fake()->numberBetween(0, 30),
        ];
    }

    public function multipleChoice(): static
    {
        return $this->state(fn(array $attributes) => [
            'question_type' => QuestionType::MULTIPLE_CHOICE,
        ]);
    }

    public function singleChoice(): static
    {
        return $this->state(fn(array $attributes) => [
            'question_type' => QuestionType::SINGLE_CHOICE,
        ]);
    }

    public function withTrial(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_trial_available' => true,
        ]);
    }

    public function withNoTrial(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_trial_available' => false,
        ]);
    }
}
