<?php

namespace Tests\Feature\Auth\Refresh;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminRefreshTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/refresh
    // -------------------------

    public function test_admin_can_refresh_token()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();
        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['access_token']
            ])
            ->assertCookie('refresh_token');
    }

    public function test_admin_refresh_does_not_affect_other_sessions()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();

        // Simulate two concurrent sessions (admin multi-device)
        $rawTokenA = Str::random(64);
        $sessionIdA = fake()->uuid();

        $rawTokenB = Str::random(64);
        $sessionIdB = fake()->uuid();

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawTokenA),
            'session_id' => $sessionIdA,
            'expires_at' => now()->addDays(7),
        ]);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawTokenB),
            'session_id' => $sessionIdB,
            'expires_at' => now()->addDays(7),
        ]);

        // Refresh session A
        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawTokenA]);

        $response->assertStatus(200);

        // Session B's token must still exist
        $this->assertDatabaseHas('refresh_tokens', [
            'token_hash' => hash('sha256', $rawTokenB),
            'session_id' => $sessionIdB,
        ]);

        // Session A's OLD token must be gone, but a new one must exist
        $this->assertDatabaseMissing('refresh_tokens', [
            'token_hash' => hash('sha256', $rawTokenA),
        ]);

        $this->assertDatabaseHas('refresh_tokens', [
            'account_id' => $account->id,
            'session_id' => $sessionIdA,
        ]);
    }

    public function test_admin_refresh_preserves_session_id()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();
        $rawToken = Str::random(64);
        $sessionId = $account->active_session_id;

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $sessionId,
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        $response->assertStatus(200);

        $this->assertEquals($sessionId, $account->fresh()->active_session_id);

        $this->assertDatabaseHas('refresh_tokens', [
            'account_id' => $account->id,
            'session_id' => $sessionId,
        ]);
    }
}
