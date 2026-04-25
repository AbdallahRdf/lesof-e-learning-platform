<?php

namespace Database\Factories;

use App\Enums\ResourceType;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    protected $model = Lesson::class;

    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'title' => fake()->sentence(3),
            'duration' => fake()->numberBetween(120, 3600),
            'resource_type' => fake()->randomElement(ResourceType::cases()),
            'resource_url' => fake()->url(),
            'order_index' => fake()->numberBetween(0, 30),
            'is_trial_available' => false,
        ];
    }

    public function hasFreeTrial(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_trial_available' => true,
        ]);
    }

    public function video(): static
    {
        return $this->state(fn(array $attributes) => [
            'resource_type' => ResourceType::VIDEO,
        ]);
    }

    public function pdf(): static
    {
        return $this->state(fn(array $attributes) => [
            'resource_type' => ResourceType::PDF,
        ]);
    }

    public function externalLink(): static
    {
        return $this->state(fn(array $attributes) => [
            'resource_type' => ResourceType::EXTERNAL_LINK,
        ]);
    }

    public function trialAvailable(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_trial_available' => true,
        ]);
    }
}
