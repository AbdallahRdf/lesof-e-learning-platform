<?php

namespace Tests\Feature;

use App\Http\Middleware\StripExternalHeaders;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VerifySessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test-session', fn() => response()->json([
            'session_id' => request()->header('x-session-id'),
        ]))->middleware('gateway.state');
    }

    // -------------------------------------------------------
    // Real Redis — integration tests (happy path + rejection)
    // These prove the actual Redis integration works correctly.
    // -------------------------------------------------------

    public function test_request_with_valid_session_passes(): void
    {
        $this->withoutMiddleware(StripExternalHeaders::class);

        $sessionId = (string) str()->uuid();
        Redis::setex("session:$sessionId", 3600, 'valid');

        $this->getJson('/test-session', ['x-session-id' => $sessionId])
            ->assertStatus(200);
    }

    public function test_request_with_nonexistent_session_returns_401(): void
    {
        $this->withoutMiddleware(StripExternalHeaders::class);

        $sessionId = (string) str()->uuid();

        $this->getJson('/test-session', ['x-session-id' => $sessionId])
            ->assertStatus(401)
            ->assertJsonStructure(['error' => ['code', 'type', 'message']]);
    }

    public function test_request_with_expired_session_returns_401(): void
    {
        $this->withoutMiddleware(StripExternalHeaders::class);

        $sessionId = (string) str()->uuid();

        Redis::setex("session:$sessionId", 1, 'valid');
        sleep(2);

        $this->getJson('/test-session', ['x-session-id' => $sessionId])
            ->assertStatus(401);
    }

    // -------------------------------------------------------
    // Mocked Redis — failure/edge case tests
    // Real Redis cannot simulate these scenarios.
    // -------------------------------------------------------

    public function test_redis_down_allows_request_to_pass(): void
    {
        $this->withoutMiddleware(StripExternalHeaders::class);

        $sessionId = (string) str()->uuid();

        Redis::shouldReceive('exists')
            ->once()
            ->andThrow(new Exception('Connection refused'));

        Log::shouldReceive('emergency')
            ->once()
            ->withArgs(fn($message) => str_contains($message, 'REDIS DOWN'));

        // Request survives — Gateway falls back to JWT-only validation
        $this->getJson('/test-session', ['x-session-id' => $sessionId])
            ->assertStatus(200);
    }
}