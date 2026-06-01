<?php

namespace Tests;

use App\Enums\Role;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Redis;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Redis::flushdb();

        $this->withoutMiddleware(EncryptCookies::class);
    }

    protected function authHeaders(?string $role = null, ?string $userId = null, ?string $sessionId = null): array
    {
        return [
            'x-user-id' => $userId ?? fake()->uuid(),
            'x-user-role' => $role ?? Role::ADMIN->value,
            'x-user-email' => fake()->email(),
            'x-user-first-name' => fake()->firstName(),
            'x-user-last-name' => fake()->lastName(),
            'x-session-id' => $sessionId ?? fake()->uuid(),
        ];
    }
}
