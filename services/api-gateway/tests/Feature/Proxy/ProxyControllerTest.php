<?php

namespace Tests\Feature\Proxy;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use \Illuminate\Http\Client\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ProxyControllerTest extends TestCase
{
    public function test_public_auth_routes_are_proxied_correctly(): void
    {
        Http::fake([
            config('services.auth-service.url') . '/*' => Http::response(['token' => 'fake-jwt'], 200)
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        $response->assertStatus(200)
            ->assertJson(['token' => 'fake-jwt']);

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

        $tokenString = $this->getToken($userId, $sessionId);

        Redis::shouldReceive('exists')
            ->once()
            ->with("session:$sessionId")
            ->andReturn(true);

        Http::fake([
            config('services.user-service.url') . '/*' => Http::response(['id' => $userId, 'name' => 'John'], 200)
        ]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $tokenString"
        ])->getJson("/api/users/$userId");

        $response->assertStatus(200);

        Http::assertSent(
            fn(Request $request) =>
            $request->url() === config('services.user-service.url') . "/api/users/$userId" &&
            $request->header('x-user-id')[0] === $userId
        );
    }
}