<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\PaymentAuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAuditLog>
 */
class PaymentAuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'from_status' => PaymentStatus::PENDING->value,
            'to_status' => PaymentStatus::SUCCESS->value,
            'actor_id' => $this->faker->uuid(),
            'action_description' => $this->faker->sentence(),
        ];
    }

    public function pending(): static
    {
        return $this->state([
            'to_status' => PaymentStatus::PENDING->value,
        ]);
    }

    public function success(): static
    {
        return $this->state([
            'to_status' => PaymentStatus::SUCCESS->value,
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'to_status' => PaymentStatus::FAILED->value,
        ]);
    }

    public function refunded(): static
    {
        return $this->state([
            'to_status' => PaymentStatus::REFUNDED->value,
        ]);
    }
}
