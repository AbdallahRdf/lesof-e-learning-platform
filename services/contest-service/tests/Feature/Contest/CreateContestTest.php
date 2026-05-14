<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateContestTest extends TestCase
{
    use RefreshDatabase;

    private function getValidPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Advanced Laravel 12',
            'summary' => 'A comprehensive contest to Laravel 12.',
            'description' => 'Detailed description of the contest.',
            'subject' => 'Web Development',
            'is_premium' => false,
            'duration' => 1500
        ], $overrides);
    }

    // -------------------------
    // POST /api/contests
    // -------------------------

    public function test_admin_can_create_a_contest(): void
    {
        $payload = $this->getValidPayload();

        $response = $this->postJson('/api/contests', $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'slug',
                    'summary',
                    'description',
                    'subject',
                    'is_premium',
                    'duration'
                ]
            ])
            ->assertJsonPath('data.title', $payload['title']);

        $this->assertDatabaseHas('contests', [
            'title' => $payload['title'],
            'is_premium' => $payload['is_premium'],
        ]);
    }

    public function test_user_cannot_create_a_contest(): void
    {
        $payload = $this->getValidPayload();

        $response = $this->postJson('/api/contests', $payload, $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_create_a_contest(): void
    {
        $payload = $this->getValidPayload();

        $response = $this->postJson('/api/contests', $payload);

        $response->assertStatus(403);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->postJson('/api/contests', [], $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['title', 'summary', 'description', 'subject', 'is_premium', 'duration']
                ]
            ]);
    }

    public function test_premium_contest_requires_price_and_has_trial(): void
    {
        $payload = $this->getValidPayload(['is_premium' => true]);

        $response = $this->postJson(
            '/api/contests',
            $payload,
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['price', 'has_trial']
                ]
            ]);
    }

    public function test_premium_contest_can_be_created_with_price_and_trial_info(): void
    {
        $payload = $this->getValidPayload([
            'is_premium' => true,
            'price' => 49.99,
            'has_trial' => true,
        ]);

        $response = $this->postJson(
            '/api/contests',
            $payload,
            $this->getAuthHeaders()
        );

        $response->assertStatus(201);
        $this->assertDatabaseHas('contests', [
            'title' => $payload['title'],
            'is_premium' => $payload['is_premium'],
            'price' => $payload['price'],
            'has_trial' => $payload['has_trial'],
        ]);
    }
}
