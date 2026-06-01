<?php

namespace Tests\Feature\Auth\ResetPassword;

use App\Enums\TerminationReason;
use App\Models\Account;
use App\Models\PasswordResetToken;
use App\Models\RefreshToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/reset-password
    // -------------------------

    public function test_user_can_reset_password()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;
        $rawToken = Str::random(60);

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', $rawToken),
            'created_at' => now(),
        ]);

        $response = $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => $rawToken,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message']);

        $this->assertNull(Redis::get("session:{$sessionId}"));
        $this->assertNull($account->fresh()->active_session_id);
    }

    public function test_reset_password_actually_changes_the_password()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;
        $oldPasswordHash = $account->password_hash;
        $rawToken = Str::random(60);

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', $rawToken),
            'created_at' => now(),
        ]);

        $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => $rawToken,
        ]);

        $account->refresh();

        $this->assertNotEquals($oldPasswordHash, $account->password_hash);
        $this->assertTrue(Hash::check('NewSecurePassword123!', $account->password_hash));
    }

    public function test_reset_password_deletes_all_reset_tokens_for_email()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;
        $rawToken = Str::random(60);

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', $rawToken),
            'created_at' => now(),
        ]);

        $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => $rawToken,
        ]);

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $account->email,
        ]);
    }

    public function test_reset_password_fails_with_invalid_token()
    {
        $account = Account::factory()->create();

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', 'real-token'),
            'created_at' => now(),
        ]);

        $response = $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => 'wrong-token',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);
    }

    public function test_reset_password_fails_with_expired_token()
    {
        $account = Account::factory()->create();
        $rawToken = Str::random(60);

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', $rawToken),
            'created_at' => now()->subHours(2),
        ]);

        $response = $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => $rawToken,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);
    }

    public function test_reset_password_fails_with_nonexistent_token()
    {
        $account = Account::factory()->create();

        $response = $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => 'nonexistent-token',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);
    }

    public function test_reset_password_terminates_all_active_sessions()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;
        $rawToken = Str::random(60);

        // Seed session in Redis
        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', Str::random(64)),
            'session_id' => $sessionId,
        ]);

        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', $rawToken),
            'created_at' => now(),
        ]);

        $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => $rawToken,
        ]);

        // All refresh tokens must be deleted
        $this->assertDatabaseMissing('refresh_tokens', [
            'account_id' => $account->id,
        ]);

        // active_session_id must be cleared
        $this->assertNull($account->fresh()->active_session_id);

        // Login history must be closed with PASSWORD_RESET reason
        $this->assertDatabaseHas('login_history', [
            'session_id' => $sessionId,
            'termination_reason' => TerminationReason::PASSWORD_RESET->value,
        ]);

        $this->assertNotNull(
            $account->loginHistory()->where('session_id', $sessionId)->first()->logout_at
        );

        // Session must be purged from Redis
        $this->assertNull(Redis::get("session:{$sessionId}"));
    }

    public function test_reset_password_does_not_change_password_on_invalid_token()
    {
        $account = Account::factory()->create();
        $originalHash = $account->password_hash;

        $response = $this->postJson('/api/auth/reset-password', [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => 'bogus-token',
        ]);

        $response->assertStatus(422);

        $this->assertEquals($originalHash, $account->fresh()->password_hash);
    }

    public function test_used_reset_token_cannot_be_reused()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;
        $rawToken = Str::random(60);

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', $rawToken),
            'created_at' => now(),
        ]);

        $payload = [
            'email' => $account->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
            'token' => $rawToken,
        ];

        // First reset — should succeed
        $first = $this->postJson('/api/auth/reset-password', $payload);
        $first->assertStatus(200);

        // Second reset with the same token — should fail
        $second = $this->postJson('/api/auth/reset-password', $payload);
        $second->assertStatus(422);
    }
}
