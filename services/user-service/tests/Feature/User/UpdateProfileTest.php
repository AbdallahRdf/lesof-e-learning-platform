<?php

namespace Tests\Feature\User;

use App\Enums\Role;
use App\Jobs\UserAvatarUpdated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PUT /users/{id}
    // -------------------------

    public function test_user_can_update_own_profile(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson(
            "/api/users/$fakeUser->id",
            [
                "first_name" => "John",
                "last_name" => "Doe",
            ],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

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

        $response = $this->putJson(
            "/api/users/$fakeUser->id",
            [
                "first_name" => "John",
                "last_name" => "Doe",
            ],
            [
                'x-user-id' => fake()->uuid(),
                'x-user-role' => Role::USER->value,
            ]
        );

        $response->assertStatus(403);
    }

    public function test_admin_cannot_update_user_profile(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson(
            "/api/users/$fakeUser->id",
            [
                "first_name" => "John",
                "last_name" => "Doe",
            ],
            [
                'x-user-id' => fake()->uuid(),
                'x-user-role' => Role::ADMIN->value,
            ]
        );

        $response->assertStatus(403);
    }

    public function test_update_validates_field_types(): void
    {
        $fakeUser = User::factory()->create();

        $response = $this->putJson(
            "/api/users/$fakeUser->id",
            [
                "first_name" => "",
                "last_name" => "",
            ],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $response->assertStatus(422);
    }

    public function test_avatar_is_updated_when_provided(): void
    {
        $fakeUser = User::factory()->create();
        $newAvatarPath = 'avatars/new_hash_123.jpg';

        $response = $this->putJson(
            "/api/users/{$fakeUser->id}",
            [
                // We send a string now, not an UploadedFile
                "avatar_path" => $newAvatarPath
            ],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $fakeUser->id,
            'avatar_path' => $newAvatarPath
        ]);
    }

    public function test_old_avatar_is_deleted_from_storage_after_update(): void
    {
        Storage::fake('s3');

        $oldPath = 'avatars/old_avatar.jpg';

        Storage::disk('s3')->put($oldPath, 'dummy content');

        $fakeUser = User::factory()->create(['avatar_path' => $oldPath]);

        $newPath = 'avatars/new_avatar.jpg';

        $this->putJson("/api/users/{$fakeUser->id}", [
            "avatar_path" => $newPath
        ], [
            'x-user-id' => $fakeUser->id,
            'x-user-role' => Role::USER->value,
        ]);

        Storage::disk('s3')->assertMissing($oldPath);
    }

    public function test_profile_fields_update_without_touching_avatar(): void
    {
        $fakeUser = User::factory()->create(['avatar_path' => 'avatars/existing.jpg']);

        $response = $this->putJson(
            "/api/users/{$fakeUser->id}",
            [
                "first_name" => "John",
            ],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $response->assertStatus(200);

        // Ensure the avatar path was not wiped out
        $this->assertDatabaseHas('users', [
            'id' => $fakeUser->id,
            'avatar_path' => 'avatars/existing.jpg'
        ]);
    }
}