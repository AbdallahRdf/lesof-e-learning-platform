<?php

namespace Database\Factories;

use App\Models\Certificate;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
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
            'user_id' => fake()->uuid(),
            'issued_at' => now(),
            'certificate_code' => 'CERT-' . strtoupper(bin2hex(random_bytes(8))),
            'score' => fake()->numberBetween(0, 100),
            'first_name_snapshot' => fake()->firstName(),
            'last_name_snapshot' => fake()->lastName(),
            'course_title_snapshot' => fake()->sentence(),
        ];
    }
}
