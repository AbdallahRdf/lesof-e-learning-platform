<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\Concerns\AssertsStatusCodes;
use PhpParser\Node\Expr\Cast\Void_;
use Tests\TestCase;

class UserControllerTest extends TestCase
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

    // -------------------------
    // GET /users/{id}
    // -------------------------

    public function test_authenticated_user_can_view_any_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->getJson("/api/users/{$user->id}", [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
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
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
        ]);

        $reponse->assertStatus(404);
    }

    public function test_unauthenticated_request_cannot_view_profile(): void
    {
        $user = User::factory()->create();

        $reponse = $this->getJson("/api/users/{$user->id}");

        $reponse->assertStatus(401);
    }

    public function test_any_service_can_get_a_user_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->getJson("/api/users/{$user->id}", [
            "X-Internal-Service-Token" => config("services.internal.token")
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
            'data' => ['id', 'first_name', 'last_name', 'full_name', 'phone', 'avatar_url']
        ])
            ->assertJsonPath('data.id', $user->id);
    }

    // -------------------------
    // POST /users (internal)
    // -------------------------

    public function test_auth_service_can_create_user_profile(): void
    {
        $fakeAccountUuid = fake()->uuid();

        $response = $this->postJson("/api/users", [
            "id" => $fakeAccountUuid,
            "first_name" => "John",
            "last_name" => "Doe",
            "phone" => "(555) 123-4567"
        ],
        [
            "X-Internal-Service-Token" => config("services.internal.token")
        ]);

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

        $response = $this->postJson("/api/users", [
            "id" => $fakeAccountUuid,
            "first_name" => "John"
        ],
        [
            "X-Internal-Service-Token" => config("services.internal.token")
        ]);

        $response->assertStatus(422);
    }

    public function test_store_rejects_duplicate_id(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->postJson("/api/users", [
            "id" => $fakeUser->id,
            "first_name" => "John",
            "last_name" => "Doe",
            "phone" => "(555) 123-4567"
        ],
        [
            "X-Internal-Service-Token" => config("services.internal.token")
        ]);

        $response->assertStatus(422);
    }

    // -------------------------
    // PUT /users/{id}
    // -------------------------

    public function test_user_can_update_own_profile(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson("/api/users/$fakeUser->id", [
            "first_name" => "John",
            "last_name" => "Doe",
        ],
        [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
            'data' => ['id', 'first_name', 'last_name', 'full_name', 'phone', 'avatar_url']
        ])
            ->assertJsonPath("data.first_name", "John")
            ->assertJsonPath("data.phone", $fakeUser->phone)
            ->assertJsonPath("data.last_name", "Doe");
    }

    public function test_user_cannot_update_another_users_profile(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson("/api/users/$fakeUser->id", [
            "first_name" => "John",
            "last_name" => "Doe",
        ],
        [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_cannot_update_user_profile(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson("/api/users/$fakeUser->id", [
            "first_name" => "John",
            "last_name" => "Doe",
        ],
        [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::ADMIN->value,
        ]);

        $response->assertStatus(403);
    }

    public function test_update_validates_field_types(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson("/api/users/$fakeUser->id", [
            "first_name" => "",
            "last_name" => "",
        ],
        [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(422);
    }

    public function test_avatar_is_updated_when_provided(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('avatar.jpg');

        $fakeUser = User::factory()->create();

        $this->putJson("/api/users/$fakeUser->id", [
            "avatar" => $file
        ],
        [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        Storage::disk('public')->assertExists('avatars/' . $file->hashName());
    }

    public function test_old_avatar_is_deleted_after_update(): void
    {
        Storage::fake('public');

        $oldFile = UploadedFile::fake()->image('old_avatar.jpg');
        $oldPath = $oldFile->store('avatars', 'public');

        $fakeUser = User::factory()->create(['avatar_url' => $oldPath]);

        $newFile = UploadedFile::fake()->image('new_avatar.jpg');

        $this->putJson("/api/users/$fakeUser->id", [
            "avatar" => $newFile
        ], [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        Storage::disk('public')->assertExists('avatars/' . $newFile->hashName());
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_avatar_must_be_an_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('avatar.pdf', 500, 'application/pdf');

        $fakeUser = User::factory()->create();

        $reponse = $this->putJson("/api/users/$fakeUser->id", [
            "avatar" => $file
        ],
        [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $reponse->assertStatus(422);
        Storage::disk('public')->assertMissing('avatars/' . $file->hashName());
    }

    public function test_avatar_must_be_under_size_limit(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('avatar.jpg', 2049);

        $fakeUser = User::factory()->create();

        $reponse = $this->putJson("/api/users/$fakeUser->id", [
            "avatar" => $file
        ],
        [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $reponse->assertStatus(422);
        Storage::disk('public')->assertMissing('avatars/' . $file->hashName());
    }

    public function test_profile_fields_update_without_touching_avatar(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson("/api/users/$fakeUser->id", [
            "first_name" => "John",
            "last_name" => "Doe",
        ],
        [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
            'data' => ['id', 'first_name', 'last_name', 'full_name', 'phone', 'avatar_url']
        ])
            ->assertJsonPath("data.avatar_url", config('app.url') . "/storage/" . $fakeUser->avatar_url);
    }

    // // -------------------------
    // DELETE /users/{id}
    // -------------------------

    public function test_user_can_delete_own_account(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->deleteJson("/api/users/$fakeUser->id", [], [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('users', ['id' => $fakeUser->id]);
    }

    public function test_admin_can_delete_any_account(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->deleteJson("/api/users/$fakeUser->id", [], [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::ADMIN->value,
        ]);

        $response->assertStatus(204);
    }

    public function test_deleting_account_deletes_the_avatar(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('avatar.jpg');
        $filePath = $file->store('avatars', 'public');

        $fakeUser = User::factory()->create(['avatar_url' => $filePath]);

        $response = $this->deleteJson("/api/users/$fakeUser->id", [], [
            'X-User-Id' => $fakeUser->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(204);
        Storage::disk('public')->assertMissing($filePath);
    }

    public function test_non_owner_user_cannot_delete_another_account(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->deleteJson("/api/users/$fakeUser->id", [], [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(403);
    }

    public function test_returns_404_when_deleting_nonexistent_user(): void
    {
        $fakeUuid = fake()->uuid();

        $response = $this->deleteJson("/api/users/$fakeUuid", [], [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::ADMIN->value,
        ]);

        $response->assertStatus(404);
    }
}