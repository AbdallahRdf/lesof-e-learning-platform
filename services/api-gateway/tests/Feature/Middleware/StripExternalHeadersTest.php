<?php

namespace Tests\Feature\Middleware;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StripExternalHeadersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Create a temporary route to test the middleware in isolation
        Route::get('/test-auth', fn() => response()->json([
            'user_id' => request()->header('x-user-id'),
            'role' => request()->header('x-user-role'),
            'session_id' => request()->header('x-session-id')
        ]));
    }

    public function test_custom_auth_headers_are_stripped(): void
    {
        $headers = [
            'x-user-id' => 999,
            'x-user-role' => 'tester'
        ];

        $this->getJson('/test-auth', $headers)
            ->assertStatus(200)
            ->assertJson([
                'user_id' => null,
                'role' => null,
            ]);
    }
}