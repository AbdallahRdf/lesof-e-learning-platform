<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class VerifyJwtSignatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Create a temporary route to test the middleware in isolation
        Route::get('/test-auth', fn() => response()->json([
            'user_id' => request()->header('x-user-id'),
            'role' => request()->header('x-user-role'),
            'session_id' => request()->header('x-session-id')
        ]))->middleware('gateway.auth');
    }

    public function test_request_without_token_returns_401(): void
    {
        $this->getJson('/test-auth')
            ->assertStatus(401)
            ->assertJsonStructure([
                'error' => ['code', 'type', 'message']
            ]);
    }

    public function test_request_with_invalid_token_returns_401(): void
    {
        $this->getJson('/test-auth', ['Authorization' => 'Bearer invalid.token.here'])
            ->assertStatus(401);
    }

    public function test_request_with_valid_token_passes(): void
    {
        $userId = (string) str()->uuid();
        $sessionId = (string) str()->uuid();

        $customClaims = [
            'sub' => $userId,
            'role' => 'admin',
            'session_id' => $sessionId,
        ];

        $payload = JWTAuth::getPayloadFactory()->customClaims($customClaims)->make();
        $tokenString = JWTAuth::encode($payload)->get();

        $this->getJson('/test-auth', ['Authorization' => "Bearer $tokenString"])
            ->assertStatus(200);
    }

    public function test_claims_are_extracted_from_valid_token(): void
    {
        $userId = (string) str()->uuid();
        $sessionId = (string) str()->uuid();

        $customClaims = [
            'sub' => $userId,
            'role' => 'admin',
            'session_id' => $sessionId,
        ];

        $payload = JWTAuth::getPayloadFactory()->customClaims($customClaims)->make();
        $tokenString = JWTAuth::encode($payload)->get();

        $this->getJson('/test-auth', ['Authorization' => "Bearer $tokenString"])
            ->assertStatus(200)
            ->assertJson([
                'user_id' => $userId,
                'role' => 'admin',
                'session_id' => $sessionId
            ]);
    }
}
