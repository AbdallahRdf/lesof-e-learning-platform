<?php

namespace Tests;

use App\Enums\Role;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
    }

    protected function getAuthHeaders(?string $userRole = null, ?string $userId = null)
    {
        return [
            'x-user-id' => $userId ?? fake()->uuid(),
            'x-user-role' => $userRole ?? Role::ADMIN->value,
            'x-user-email' => fake()->email(),
            'x-user-first-name' => fake()->firstName(),
            'x-user-last-name' => fake()->lastName(),
        ];
    }
}
