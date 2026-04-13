<?php

namespace Tests\Feature\User;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListUsersTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // GET /users
    // -------------------------

    public function test_admin_can_list_users(): void
    {
        User::factory()->count(3)->create();

        $response = $this->getJson('/api/users', [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::ADMIN->value,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    ['id', 'first_name', 'last_name', 'full_name', 'phone', 'avatar_url']
                ],
                'meta',
                'links',
            ])
            ->assertJsonCount(3, 'data');
    }

    public function test_non_admin_cannot_list_users(): void
    {
        $response = $this->getJson('/api/users', [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_list_users(): void
    {
        $response = $this->getJson('/api/users');

        $response->assertStatus(401);
    }
}