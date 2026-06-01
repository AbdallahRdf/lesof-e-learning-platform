<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\RefreshToken;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RefreshToken>
 */
class RefreshTokenFactory extends Factory
{
    protected $model = RefreshToken::class;

    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'account_id' => Account::factory(),
            'token_hash' => hash('sha256', Str::random(64)),
            'session_id' => fake()->uuid(),
            'expires_at' => now()->addDays(7),
            'cached_first_name' => fake()->firstName(),
            'cached_last_name' => fake()->lastName(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn() => ['expires_at' => now()->subDay()]);
    }
}
