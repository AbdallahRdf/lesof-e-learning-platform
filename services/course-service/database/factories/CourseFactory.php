<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'slug' => fake()->slug(),
            'summary' => fake()->sentence(10),
            'description' => fake()->paragraphs(3, true),
            'requirements' => [fake()->sentence(), fake()->sentence()],
            'skills' => [fake()->word(), fake()->word(), fake()->word()],
            'tags' => [fake()->word(), fake()->word()],
            'cover_image' => 'course-covers/' . fake()->uuid() . '.jpg',
            'duration' => fake()->numberBetween(1800, 36000),
            'price' => fake()->numberBetween(0, 10000),
            'is_premium' => fake()->boolean(30),
            'has_trial' => fake()->boolean(50),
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

    public function published(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_published' => true,
        ]);
    }
}
