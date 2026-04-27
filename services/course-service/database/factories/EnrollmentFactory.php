<?php

namespace Database\Factories;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentTerminationReason;
use App\Enums\EnrollmentType;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fake()->uuid(),
            'course_id' => Course::factory(),
            'enrollment_type' => EnrollmentType::FULL,
            'source' => EnrollmentSource::FREE_TIER,
            'enrolled_at' => now()
        ];
    }

    public function trial(): static
    {
        return $this->state(fn(array $attributes) => [
            'enrollment_type' => EnrollmentType::TRIAL,
        ]);
    }

    public function full(): static
    {
        return $this->state(fn(array $attributes) => [
            'enrollment_type' => EnrollmentType::FULL,
        ]);
    }

    public function withPayment(): static
    {
        return $this->state(fn(array $attributes) => [
            'source' => EnrollmentSource::PAYMENT,
            'source_reference_id' => fake()->uuid(),
        ]);
    }

    public function withAdminManual(): static
    {
        return $this->state(fn(array $attributes) => [
            'source' => EnrollmentSource::ADMIN_MANUAL,
            'source_reference_id' => fake()->uuid(),
        ]);
    }

    public function terminatedByUserUnenrolled(): static
    {
        return $this->state(fn(array $attributes) => [
            'deleted_at' => now(),
            'termination_reason' => EnrollmentTerminationReason::USER_UNENROLLED,
        ]);
    }

    public function terminatedByAdminRevoked(): static
    {
        return $this->state(fn(array $attributes) => [
            'deleted_at' => now(),
            'termination_reason' => EnrollmentTerminationReason::ADMIN_REVOKED,
            'revoked_by' => fake()->uuid(),
        ]);
    }

    public function terminatedByPaymentRefunded(): static
    {
        return $this->state(fn(array $attributes) => [
            'deleted_at' => now(),
            'termination_reason' => EnrollmentTerminationReason::PAYMENT_REFUNDED,
        ]);
    }
}
