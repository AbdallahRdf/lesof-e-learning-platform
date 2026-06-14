<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => Hash::make('password'),
            'role' => Role::USER,
            'active_session_id' => null,
            'email_verified_at' => now(),
            'deactivated_at' => null,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn() => ['role' => Role::ADMIN]);
    }

    public function notVerified(): static
    {
        return $this->state(fn() => ['email_verified_at' => null]);
    }

    public function verified(): static
    {
        return $this->state(fn() => ['email_verified_at' => now()]);
    }

    public function deactivated(): static
    {
        return $this->state(fn() => ['deactivated_at' => now()]);
    }

    public function withActiveSession(): static
    {
        return $this->state(fn() => ['active_session_id' => fake()->uuid()]);
    }

    public function softDeleted(): static
    {
        return $this->state(fn() => ['deleted_at' => now()]);
    }
}
