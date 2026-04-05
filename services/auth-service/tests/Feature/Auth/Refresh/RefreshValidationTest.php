<?php

namespace Tests\Feature\Auth\Refresh;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RefreshValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/refresh
    // -------------------------

    public function test_refresh_fails_without_cookie()
    {
        $response = $this->postJson('/api/auth/refresh');

        $response->assertStatus(401)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);
    }

    public function test_refresh_fails_with_invalid_token()
    {
        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => 'totally-invalid-token']);

        $response->assertStatus(401)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);
    }

    public function test_refresh_fails_with_expired_token()
    {
        $account = Account::factory()->withActiveSession()->create();
        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        $response->assertStatus(401)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);

        // Expired token should be cleaned up
        $this->assertDatabaseMissing('refresh_tokens', [
            'token_hash' => hash('sha256', $rawToken),
        ]);
    }

    public function test_refresh_fails_for_deactivated_account()
    {
        $account = Account::factory()->withActiveSession()->deactivated()->create();
        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        $response->assertStatus(403)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);
    }
}
