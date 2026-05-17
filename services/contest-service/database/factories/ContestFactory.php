<?php

namespace Database\Factories;

use App\Models\Contest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contest>
 */
class ContestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'slug' => fake()->slug(),
            'summary' => fake()->sentence(10),
            'description' => fake()->paragraphs(3, true),
            'requirements' => [fake()->sentence(), fake()->sentence()],
            'covered_topics' => [fake()->word(), fake()->word(), fake()->word()],
            'tags' => [fake()->word(), fake()->word()],
            'cover_image' => 'contest-covers/' . fake()->uuid() . '.jpg',
            'duration' => fake()->numberBetween(30, 180),
            'price' => fake()->numberBetween(0, 10000),
            'is_premium' => fake()->boolean(30),
            'has_trial' => fake()->boolean(50),
            'max_retries' => fake()->numberBetween(1, 5),
            'passing_score' => fake()->numberBetween(50, 100),
        ];
    }

    public function premium(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_premium' => true,
            'price' => fake()->numberBetween(1000, 10000),
        ]);
    }

    public function free(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_premium' => false,
            'price' => 0,
        ]);
    }

    public function softDeleted(): static
    {
        return $this->state(fn(array $attributes) => [
            'deleted_at' => now(),
        ]);
    }

    public function withTrial(): static
    {
        return $this->state(fn(array $attributes) => [
            'has_trial' => true,
        ]);
    }

    public function withNoTrial(): static
    {
        return $this->state(fn(array $attributes) => [
            'has_trial' => false,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_published' => true,
        ]);
    }
}
