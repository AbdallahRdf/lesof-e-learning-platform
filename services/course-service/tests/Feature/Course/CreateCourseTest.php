<?php

namespace Tests\Feature\Course;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateCourseTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /api/courses
    // -------------------------

    public function test_admin_can_create_a_course(): void
    {
        $payload = [
            'title' => 'Advanced Laravel 12',
            'summary' => 'A comprehensive guide to Laravel 12.',
            'description' => 'Detailed description of the course.',
            'subject' => 'Web Development',
            'is_premium' => false,
        ];

        $response = $this->postJson('/api/courses', $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'slug',
                    'summary',
                    'description',
                    'subject',
                    'is_premium'
                ]
            ])
            ->assertJsonPath('data.title', 'Advanced Laravel 12');

        $this->assertDatabaseHas('courses', [
            'title' => 'Advanced Laravel 12',
            'is_premium' => false,
        ]);
    }

    public function test_user_cannot_create_a_course(): void
    {
        $payload = [
            'title' => 'Advanced Laravel 12',
            'summary' => 'A comprehensive guide to Laravel 12.',
            'description' => 'Detailed description of the course.',
            'subject' => 'Web Development',
            'is_premium' => false,
        ];

        $response = $this->postJson('/api/courses', $payload, $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_create_a_course(): void
    {
        $payload = [
            'title' => 'Advanced Laravel 12',
            'summary' => 'A comprehensive guide to Laravel 12.',
            'description' => 'Detailed description of the course.',
            'subject' => 'Web Development',
            'is_premium' => false,
        ];

        $response = $this->postJson('/api/courses', $payload);

        $response->assertStatus(403);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->postJson('/api/courses', [], $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['title', 'summary', 'description', 'subject', 'is_premium']
                ]
            ]);
    }

    public function test_premium_course_requires_price_and_has_trial(): void
    {
        $payload = [
            'title' => 'Premium Laravel 12',
            'summary' => 'A comprehensive guide to Laravel 12.',
            'description' => 'Detailed description of the course.',
            'subject' => 'Web Development',
            'is_premium' => true,
        ];

        $response = $this->postJson('/api/courses', $payload, $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['price', 'has_trial']
                ]
            ]);
    }

    public function test_premium_course_can_be_created_with_price_and_trial_info(): void
    {
        $payload = [
            'title' => 'Premium Laravel 12',
            'summary' => 'A comprehensive guide to Laravel 12.',
            'description' => 'Detailed description of the course.',
            'subject' => 'Web Development',
            'is_premium' => true,
            'price' => 49.99,
            'has_trial' => true,
        ];

        $response = $this->postJson('/api/courses', $payload, $this->getAuthHeaders());

        $response->assertStatus(201);
        $this->assertDatabaseHas('courses', [
            'title' => 'Premium Laravel 12',
            'is_premium' => true,
            'price' => 49.99,
            'has_trial' => true,
        ]);
    }
}
