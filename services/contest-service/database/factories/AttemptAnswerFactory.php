<?php

namespace Database\Factories;

use App\Models\AttemptAnswer;
use App\Models\Choice;
use App\Models\ContestAttempt;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttemptAnswer>
 */
class AttemptAnswerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attempt_id' => ContestAttempt::factory(),
            'question_id' => Question::factory(),
            'choice_id' => Choice::factory(),
            'question_text_snapshot' => fake()->sentence(),
            'choice_text_snapshot' => fake()->sentence(),
            'is_correct' => fake()->boolean()
        ];
    }
}
