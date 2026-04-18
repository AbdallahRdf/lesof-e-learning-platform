<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\StripExternalHeaders;
use App\Http\Middleware\VerifyJwtSignature;
use App\Http\Middleware\VerifySession;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimiterTest extends TestCase
{

    protected function shouldDisableThrottling(): bool
    {
        return false;
    }

    public function test_auth_login_is_rate_limited()
    {
        Http::fake([
            config('services.auth-service.url') . '/*' => Http::response([], 401)
        ]);

        $limit = config('services.rate_limits.auth');

        RateLimiter::clear('auth:127.0.0.1');

        for ($i = 0; $i < $limit; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'fake@example.com',
                'password' => 'wrong'
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'fake@example.com',
            'password' => 'wrong'
        ])->assertStatus(429);
    }

    public function test_protected_api_routes_are_rate_limited_per_user()
    {
        $this->withoutMiddleware([
            StripExternalHeaders::class,
            VerifyJwtSignature::class,
            VerifySession::class,
        ]);

        Http::fake([
            config('services.user-service.url') . '/*' => Http::response([], 404)
        ]);

        $limit = config('services.rate_limits.protected');
        $userId = 'user_123';

        // Clear the cache for this specific user ID
        RateLimiter::clear("protected:{$userId}");

        // Exhaust the limit
        for ($i = 0; $i < $limit; $i++) {
            $this->withHeaders(['x-user-id' => $userId])
                ->getJson("/api/users/{$userId}")
                ->assertStatus(404);
        }

        // Hit the wall
        $this->withHeaders(['x-user-id' => $userId])
            ->getJson("/api/users/{$userId}")
            ->assertStatus(429);
    }
}
