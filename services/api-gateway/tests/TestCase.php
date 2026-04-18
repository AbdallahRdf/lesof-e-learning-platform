<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tymon\JWTAuth\Facades\JWTAuth;


abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Disable throttling for all tests to prevent interference
        if ($this->shouldDisableThrottling()) {
            $this->withoutMiddleware(ThrottleRequests::class);
        }
    }

    /**
     * Determine if throttling should be disabled.
     * Override this in specific test classes to re-enable it.
     */
    protected function shouldDisableThrottling(): bool
    {
        return true;
    }

    /**
     * Generate a valid JWT token.
     * @param mixed $userId
     * @param mixed $sessionId
     * @return string
     */
    protected function getToken(?string $userId = null, ?string $sessionId = null): string
    {
        $userId = $userId ?? (string) str()->uuid();
        $sessionId = $sessionId ?? (string) str()->uuid();

        $customClaims = [
            'sub' => $userId,
            'role' => 'admin',
            'session_id' => $sessionId,
        ];

        $payload = JWTAuth::getPayloadFactory()->customClaims($customClaims)->make();
        return JWTAuth::encode($payload)->get();
    }
}
