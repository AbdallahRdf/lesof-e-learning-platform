<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateContestTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PATCH /api/contests/{contest}
    // -------------------------

    public function test_admin_can_update_a_contest(): void
    {
        $contest = Contest::factory()->free()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
            'summary' => 'Updated summary.',
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Laravel Course')
            ->assertJsonPath('data.summary', 'Updated summary.');

        $this->assertDatabaseHas('contests', [
            'id' => $contest->id,
            'title' => 'Updated Laravel Course',
            'summary' => 'Updated summary.',
        ]);
    }

    public function test_cannot_update_a_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
            'summary' => 'Updated summary.',
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_update_a_contest(): void
    {
        $contest = Contest::factory()->free()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload, $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_update_a_contest(): void
    {
        $contest = Contest::factory()->free()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload);

        $response->assertStatus(403);
    }

    public function test_updating_to_premium_requires_price_and_has_trial(): void
    {
        $contest = Contest::factory()->free()->create();

        $payload = [
            'is_premium' => true,
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['price', 'has_trial']
                ]
            ]);
    }

    public function test_can_update_contest_to_premium(): void
    {
        $contest = Contest::factory()->free()->create();

        $payload = [
            'is_premium' => true,
            'price' => 59.99,
            'has_trial' => true,
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);

        $this->assertDatabaseHas('contests', [
            'id' => $contest->id,
            'is_premium' => true,
            'price' => 59.99,
            'has_trial' => true,
        ]);
    }

    public function test_can_publish_and_unpublish_contest(): void
    {
        $contest = Contest::factory()->create();

        $payload = [
            'is_published' => true,
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.is_published', true);

        $this->assertDatabaseHas('contests', [
            'id' => $contest->id,
            'is_published' => true,
        ]);
    }

    public function test_can_unpublish_contest(): void
    {
        $contest = Contest::factory()->published()->create();

        $payload = [
            'is_published' => false,
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.is_published', false);

        $this->assertDatabaseHas('contests', [
            'id' => $contest->id,
            'is_published' => false,
        ]);
    }
}
