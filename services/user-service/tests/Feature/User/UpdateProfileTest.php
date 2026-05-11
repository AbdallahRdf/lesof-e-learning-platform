<?php

namespace Tests\Feature\User;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
        Storage::fake('public');

        $file = UploadedFile::fake()->image('avatar.jpg');

        $fakeUser = User::factory()->create();

        $this->putJson(
            "/api/users/$fakeUser->id",
            [
                "avatar" => $file
            ],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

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
            'x-user-id' => $fakeUser->id,
            'x-user-role' => Role::USER->value,
        ]);

        Storage::disk('public')->assertExists('avatars/' . $newFile->hashName());
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_avatar_must_be_an_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('avatar.pdf', 500, 'application/pdf');

        $fakeUser = User::factory()->create();

        $reponse = $this->putJson(
            "/api/users/$fakeUser->id",
            [
                "avatar" => $file
            ],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $reponse->assertStatus(422);
        Storage::disk('public')->assertMissing('avatars/' . $file->hashName());
    }

    public function test_avatar_must_be_under_size_limit(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('avatar.jpg', 2049);

        $fakeUser = User::factory()->create();

        $reponse = $this->putJson(
            "/api/users/$fakeUser->id",
            [
                "avatar" => $file
            ],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $reponse->assertStatus(422);
        Storage::disk('public')->assertMissing('avatars/' . $file->hashName());
    }

    public function test_profile_fields_update_without_touching_avatar(): void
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
            ->assertJsonPath("data.avatar_url", config('services.media-server.url') . "/{$fakeUser->avatar_url}");
    }
}