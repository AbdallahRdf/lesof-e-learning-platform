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
            'provider_name' => 'cmi',
            'provider_transaction_id' => null,
            'client_secret' => null,
            'raw_response_payload' => ['status' => 'pending'],
        ];
    }
}
