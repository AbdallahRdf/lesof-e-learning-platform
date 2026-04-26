<?php

namespace Tests\Feature\Course;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetCoursesTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_list_courses(): void
    {
        Course::factory()->count(3)->create();

        $response = $this->getJson('/api/courses');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'slug', 'summary', 'subject', 'cover_image', 'duration', 'is_premium', 'tags']
                ],
                'links',
                'meta'
            ]);
    }

    public function test_soft_deleted_courses_are_not_listed(): void
    {
        Course::factory()->count(3)->create();
        Course::factory()->softDeleted()->create();

        $response = $this->getJson('/api/courses');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_course_list_supports_cursor_pagination(): void
    {
        Course::factory()->create(['created_at' => now()->subDays(2)]);
        $targetCourse = Course::factory()->create(['created_at' => now()->subDays(1)]);

        Course::factory()->create(['created_at' => now()->subHours(5)]);
        $newestCourse = Course::factory()->create(['created_at' => now()]);

        // Get the first page (2 per page)
        $response = $this->getJson('/api/courses?per_page=2');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->assertEquals($newestCourse->id, $response->json('data.0.id'));

        $nextCursor = $response->json('meta.next_cursor');
        $this->assertNotNull($nextCursor);

        // Get the second page
        $secondResponse = $this->getJson("/api/courses?per_page=2&cursor={$nextCursor}");

        $secondResponse->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // The first item of the second page should be the 3rd newest course
        $this->assertEquals($targetCourse->id, $secondResponse->json('data.0.id'));
    }
}