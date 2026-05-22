<?php

namespace Tests\Feature\User;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewProfileTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // GET /users/{id}
    // -------------------------

    public function test_authenticated_user_can_view_any_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->getJson("/api/users/{$user->id}", [
            'x-user-id' => fake()->uuid(),
            'x-user-role' => Role::USER->value,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'first_name', 'last_name', 'full_name', 'phone', 'avatar_url']
            ])
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_returns_404_for_nonexistent_user(): void
    {
        $nonExistentUserId = fake()->uuid();

        $reponse = $this->getJson("/api/users/{$nonExistentUserId}", [
            'x-user-id' => fake()->uuid(),
            'x-user-role' => Role::USER->value,
        ]);

        $reponse->assertStatus(404);
    }

    public function test_unauthenticated_request_cannot_view_profile(): void
    {
        $user = User::factory()->create();

        $reponse = $this->getJson("/api/users/{$user->id}");

        $reponse->assertStatus(403);
    }

    public function test_any_service_can_get_a_user_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->getJson("/api/users/{$user->id}", [
            "x-internal-service-token" => config("services.internal.token")
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'first_name', 'last_name', 'full_name', 'phone', 'avatar_url']
            ])
            ->assertJsonPath('data.id', $user->id);
    }
}