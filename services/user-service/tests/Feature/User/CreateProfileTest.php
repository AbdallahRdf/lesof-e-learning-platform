<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateProfileTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /users (internal)
    // -------------------------

    public function test_auth_service_can_create_user_profile(): void
    {
        $fakeAccountUuid = fake()->uuid();

        $response = $this->postJson(
            "/api/users",
            [
                "id" => $fakeAccountUuid,
                "first_name" => "John",
                "last_name" => "Doe",
                "phone" => "(555) 123-4567"
            ],
            [
                "X-Internal-Service-Token" => config("services.internal.token")
            ]
        );

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['id', 'first_name', 'last_name', 'full_name', 'phone', 'avatar_url']
            ])
            ->assertJsonPath("data.id", $fakeAccountUuid);
    }

    public function test_store_rejects_request_without_internal_token(): void
    {
        $fakeAccountUuid = fake()->uuid();

        $response = $this->postJson("/api/users", [
            "id" => $fakeAccountUuid,
            "first_name" => "John",
            "last_name" => "Doe",
            "phone" => "(555) 123-4567"
        ]);

        $response->assertStatus(403);
    }

    public function test_store_validates_required_fields(): void
    {
        $fakeAccountUuid = fake()->uuid();

        $response = $this->postJson(
            "/api/users",
            [
                "id" => $fakeAccountUuid,
                "first_name" => "John"
            ],
            [
                "X-Internal-Service-Token" => config("services.internal.token")
            ]
        );

        $response->assertStatus(422);
    }

    public function test_store_rejects_duplicate_id(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->postJson(
            "/api/users",
            [
                "id" => $fakeUser->id,
                "first_name" => "John",
                "last_name" => "Doe",
                "phone" => "(555) 123-4567"
            ],
            [
                "X-Internal-Service-Token" => config("services.internal.token")
            ]
        );

        $response->assertStatus(422);
    }
}