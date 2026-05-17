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
        Course::factory()->published()->count(3)->create();

        $response = $this->getJson('/api/courses');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'slug', 'summary', 'cover_image', 'duration', 'is_premium', 'tags']
                ],
                'links',
                'meta'
            ]);
    }

    public function test_soft_deleted_courses_are_not_listed(): void
    {
        Course::factory()->published()->count(3)->create();
        Course::factory()->published()->softDeleted()->create();

        $response = $this->getJson('/api/courses');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_course_list_supports_cursor_pagination(): void
    {
        Course::factory()->published()->create(['created_at' => now()->subDays(2)]);
        $targetCourse = Course::factory()->published()->create(['created_at' => now()->subDays(1)]);

        Course::factory()->published()->create(['created_at' => now()->subHours(5)]);
        $newestCourse = Course::factory()->published()->create(['created_at' => now()]);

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

    public function test_anyone_can_filter_courses_by_search_and_tags(): void
    {
        Course::factory()->published()->create([
            'title' => 'Laravel Mastery',
            'tags' => ['php', 'backend']
        ]);
        Course::factory()->published()->create([
            'title' => 'React Basics',
            'tags' => ['js', 'frontend']
        ]);
        Course::factory()->published()->create([
            'title' => 'Advanced PHP',
            'tags' => ['php']
        ]);

        // Search by title
        $response = $this->getJson('/api/courses?search=Laravel');
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        // Filter by tags
        $response = $this->getJson('/api/courses?tags[]=php');
        $response->assertStatus(200)->assertJsonCount(2, 'data');

        // Search and filter combined
        $response = $this->getJson('/api/courses?search=Advanced&tags[]=php');
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }
}