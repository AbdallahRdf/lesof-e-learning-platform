<?php

namespace Tests\Feature;

use App\Jobs\AccountCreated;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_can_request_email_verification()
    {
        $account = Account::factory()->notVerified()->create();

        $response = $this->postJson('/api/auth/email-verifications', [
            'email' => $account->email,
        ]);

        $response->assertStatus(204);

        Queue::assertPushed(AccountCreated::class, function ($job) use ($account) {
            return $job->accountId === $account->id && $job->email === $account->email;
        });

        $this->assertTrue((bool) Redis::exists("email_verification_cooldown:{$account->id}"));
    }

    public function test_request_email_verification_is_rate_limited_by_cooldown()
    {
        $account = Account::factory()->notVerified()->create();

        $this->postJson('/api/auth/email-verifications', [
            'email' => $account->email,
        ])->assertStatus(204);

        $response = $this->postJson('/api/auth/email-verifications', [
            'email' => $account->email,
        ]);

        $response->assertStatus(429);

        Queue::assertPushed(AccountCreated::class, 1);
    }

    public function test_cannot_request_verification_if_already_verified()
    {
        $account = Account::factory()->verified()->create();

        $response = $this->postJson('/api/auth/email-verifications', [
            'email' => $account->email,
        ]);

        $response->assertStatus(409);
        Queue::assertNothingPushed();
    }

    public function test_can_complete_email_verification()
    {
        $account = Account::factory()->notVerified()->create();

        $token = 'test-token-xyz';
        Redis::setex("email_verification_token:{$token}", 3600, $account->id);

        $response = $this->patchJson('/api/auth/email-verifications', [
            'token' => $token,
        ]);

        $response->assertStatus(204);

        $this->assertNotNull($account->fresh()->email_verified_at);
        $this->assertFalse((bool) Redis::exists("email_verification_token:{$token}"));
    }

    public function test_cannot_complete_verification_with_invalid_token()
    {
        $response = $this->patchJson('/api/auth/email-verifications', [
            'token' => 'invalid-token-123',
        ]);

        $response->assertStatus(404);
    }
}
