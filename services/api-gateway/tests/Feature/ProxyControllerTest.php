<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use \Illuminate\Http\Client\Request;
use JWTAuth;
use Tests\TestCase;

class ProxyControllerTest extends TestCase
{
    public function test_public_auth_routes_are_proxied_correctly(): void
    {
        // 1. Intercept the outbound request. Don't actually send it over the network.
        // Return a fake 200 OK with a dummy body.
        Http::fake([
            config('services.auth-service.url') . '/*' => Http::response(['token' => 'fake-jwt'], 200)
        ]);

        // 2. Make the request to the Gateway
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        // 3. Assert the Gateway returned what the fake microservice sent back
        $response->assertStatus(200)
            ->assertJson(['token' => 'fake-jwt']);

        // 4. THE MOST IMPORTANT PART: Assert the Gateway formatted the outbound request correctly
        Http::assertSent(function (Request $request) {
            return $request->url() === config('services.auth-service.url') . '/api/auth/login' &&
                $request->method() === 'POST' &&
                json_decode($request->body())->email === 'test@example.com';
        });
    }

    public function test_protected_user_routes_are_proxied_with_headers(): void
    {
        $userId = (string) str()->uuid();
        $sessionId = (string) str()->uuid();

        $customClaims = [
            'sub' => $userId,
            'role' => 'admin',
            'session_id' => $sessionId,
        ];

        // 1. Generate the valid token
        $payload = \Tymon\JWTAuth\Facades\JWTAuth::getPayloadFactory()->customClaims($customClaims)->make();
        $tokenString = \Tymon\JWTAuth\Facades\JWTAuth::encode($payload)->get();

        // 2. EXPLICIT MOCK: Tell Redis to allow this specific session to pass
        Redis::shouldReceive('exists')
            ->once()
            ->with("session:$sessionId")
            ->andReturn(true);

        // 3. Fake the downstream User Service
        Http::fake([
            config('services.user-service.url') . '/*' => Http::response(['id' => $userId, 'name' => 'John'], 200)
        ]);

        // 4. Fire the request
        $response = $this->withHeaders([
            'Authorization' => "Bearer $tokenString"
        ])->getJson("/api/users/$userId");

        // 5. Assert the Gateway let it through
        $response->assertStatus(200);

        // 6. Assert the Gateway forwarded the dynamic ID, not a hardcoded string
        Http::assertSent(
            fn(Request $request) =>
            $request->url() === config('services.user-service.url') . "/api/users/$userId" &&
            $request->header('X-User-Id')[0] === $userId
        );
    }
}