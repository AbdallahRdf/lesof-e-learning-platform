<?php

namespace Database\Factories;

use App\Models\GatewayPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GatewayPayment>
 */
class GatewayPaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_name' => 'stripe',
            'provider_transaction_id' => 'pi_' . $this->faker->uuid(),
            'client_secret' => 'pi_' . $this->faker->uuid() . '_secret_' . $this->faker->uuid(),
            'raw_response_payload' => json_encode(['status' => 'succeeded']),
        ];
    }
}
