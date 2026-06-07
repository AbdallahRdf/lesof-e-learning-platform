<?php

namespace Database\Factories;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\PurchasableType;
use App\Models\BankTransfer;
use App\Models\GatewayPayment;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => $this->faker->uuid(),
            'user_email' => $this->faker->email(),
            'user_first_name' => $this->faker->firstName(),
            'user_last_name' => $this->faker->lastName(),
            'purchasable_type' => $this->faker->randomElement([PurchasableType::COURSE, PurchasableType::CONTEST]),
            'purchasable_id' => $this->faker->uuid(),
            'amount' => $this->faker->numberBetween(100, 10000),
            'currency' => 'USD',
            'status' => $this->faker->randomElement([PaymentStatus::PENDING, PaymentStatus::SUCCESS, PaymentStatus::FAILED]),
            'payment_method_type' => $this->faker->randomElement([PaymentMethodType::GATEWAY_PAYMENT, PaymentMethodType::BANK_TRANSFER]),
            'payment_method_id' => $this->faker->uuid(),
            'purchasable_title' => $this->faker->sentence(),
            'purchasable_slug' => $this->faker->slug(),
        ];
    }

    public function pending(): static
    {
        return $this->state([
            'status' => PaymentStatus::PENDING,
        ]);
    }

    public function success(): static
    {
        return $this->state([
            'status' => PaymentStatus::SUCCESS,
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'status' => PaymentStatus::FAILED,
        ]);
    }

    public function refunded(): static
    {
        return $this->state([
            'status' => PaymentStatus::REFUNDED,
        ]);
    }

    public function gatewayPayment(): static
    {
        return $this->state([
            'payment_method_type' => PaymentMethodType::GATEWAY_PAYMENT,
            'payment_method_id' => GatewayPayment::factory(),
        ]);
    }

    public function bankTransfer(): static
    {
        return $this->state([
            'payment_method_type' => PaymentMethodType::BANK_TRANSFER,
            'payment_method_id' => BankTransfer::factory(),
        ]);
    }
}
