<?php

namespace Tests;

use App\Enums\Role;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getAuthHeaders(?string $userRole = null, ?string $userId = null)
    {
        return [
            'x-user-id' => $userId ?? fake()->uuid(),
            'x-user-role' => $userRole ?? Role::ADMIN->value,
        ];
    }
}
