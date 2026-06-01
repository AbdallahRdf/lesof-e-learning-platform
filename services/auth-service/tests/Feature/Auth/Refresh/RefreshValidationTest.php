<?php

namespace Tests\Feature\Auth\Refresh;

use App\Enums\TerminationReason;
use App\Models\Account;
use App\Models\RefreshToken;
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

    public function test_refresh_fails_with_expired_token_and_closes_its_history()
    {
        $account = Account::factory()->withActiveSession()->create();
        $rawToken = Str::random(64);

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => now()->subDay()
        ]);

        $account->loginHistory()->create([
            'session_id' => $account->active_session_id,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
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

        // The login history should be closed
        $this->assertDatabaseHas('login_history', [
            'session_id' => $account->active_session_id,
            'termination_reason' => TerminationReason::EXPIRED->value,
        ]);
    }

    public function test_refresh_fails_for_deactivated_account()
    {
        $account = Account::factory()->withActiveSession()->deactivated()->create();
        $rawToken = Str::random(64);

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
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
