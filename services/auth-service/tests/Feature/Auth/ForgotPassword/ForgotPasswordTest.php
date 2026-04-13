<?php

namespace Tests\Feature\Auth\ForgotPassword;

use App\Models\Account;
use App\Models\PasswordResetToken;
use App\Jobs\PasswordResetRequested;
use Illuminate\Support\Facades\Queue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/forgot-password
    // -------------------------

    public function test_forgot_password_sends_notification_for_existing_account()
    {
        Queue::fake();

        $account = Account::factory()->create();

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => $account->email,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message']);

        Queue::assertPushed(PasswordResetRequested::class, fn($job) => $job->getEmail() === $account->email);
    }

    public function test_forgot_password_creates_token_record()
    {
        Queue::fake();

        $account = Account::factory()->create();

        $this->postJson('/api/auth/forgot-password', [
            'email' => $account->email,
        ]);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $account->email,
        ]);
    }

    public function test_forgot_password_returns_same_response_for_nonexistent_email()
    {
        Queue::fake();

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'nonexistent@ceres.com',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message']);

        Queue::assertNotPushed(PasswordResetRequested::class);

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'nonexistent@ceres.com',
        ]);
    }

    public function test_forgot_password_rate_limits_to_once_per_minute()
    {
        Queue::fake();

        $account = Account::factory()->create();

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', 'existing-token'),
            'created_at' => now(),
        ]);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => $account->email,
        ]);

        $response->assertStatus(429)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                ],
            ]);
    }

    public function test_forgot_password_allows_retry_after_one_minute()
    {
        Queue::fake();

        $account = Account::factory()->create();

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => hash('sha256', 'old-token'),
            'created_at' => now()->subMinutes(2),
        ]);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => $account->email,
        ]);

        $response->assertStatus(200);

        Queue::assertPushed(PasswordResetRequested::class, fn($job) => $job->getEmail() === $account->email);
    }

    public function test_forgot_password_replaces_old_token_on_new_request()
    {
        Queue::fake();

        $account = Account::factory()->create();
        $oldHash = hash('sha256', 'old-token');

        PasswordResetToken::create([
            'email' => $account->email,
            'token_hash' => $oldHash,
            'created_at' => now()->subMinutes(2),
        ]);

        $this->postJson('/api/auth/forgot-password', [
            'email' => $account->email,
        ]);

        // Old token must be gone
        $this->assertDatabaseMissing('password_reset_tokens', [
            'token_hash' => $oldHash,
        ]);

        // A new token must exist
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $account->email,
        ]);

        $this->assertDatabaseCount('password_reset_tokens', 1);
    }
}
