<?php

namespace Tests\Feature\Auth\Refresh;

use App\Models\Account;
use App\Models\RefreshToken;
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

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id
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

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawTokenA),
            'session_id' => $sessionIdA
        ]);

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawTokenB),
            'session_id' => $sessionIdB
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

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $sessionId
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
