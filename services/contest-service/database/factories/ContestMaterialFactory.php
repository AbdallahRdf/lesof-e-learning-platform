<?php

namespace Database\Factories;

use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContestMaterial>
 */
class ContestMaterialFactory extends Factory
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
            'title' => fake()->title(),
            'file_path' => fake()->filePath(),
            'original_filename' => fake()->title(),
            'file_size' => fake()->randomNumber()
        ];
    }
}
