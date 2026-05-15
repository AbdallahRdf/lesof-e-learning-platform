<?php

namespace Tests\Feature\Question;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reorder_contest_questions(): void
    {
        $contest = Contest::factory()->create();
        $q1 = Question::factory()->create(['contest_id' => $contest->id, 'order_index' => 1]);
        $q2 = Question::factory()->create(['contest_id' => $contest->id, 'order_index' => 2]);
        $q3 = Question::factory()->create(['contest_id' => $contest->id, 'order_index' => 3]);

        $payload = [
            'ids' => [
                $q3->id,
                $q1->id,
                $q2->id,
            ],
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}/questions/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);

        $this->assertDatabaseHas('questions', ['id' => $q3->id, 'order_index' => 1]);
        $this->assertDatabaseHas('questions', ['id' => $q1->id, 'order_index' => 2]);
        $this->assertDatabaseHas('questions', ['id' => $q2->id, 'order_index' => 3]);
    }

    public function test_cannot_reorder_contest_questions_if_contest_is_soft_deleted(): void
    {
        $contest = Contest::factory()->softDeleted()->create();
        $q1 = Question::factory()->create(['contest_id' => $contest->id, 'order_index' => 1]);

        $payload = [
            'ids' => [
                $q1->id
            ],
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}/questions/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_reorder_contest_questions(): void
    {
        $contest = Contest::factory()->create();
        $q1 = Question::factory()->create(['contest_id' => $contest->id, 'order_index' => 1]);

        $payload = [
            'ids' => [$q1->id],
        ];

        $response = $this->patchJson("/api/contests/{$contest->slug}/questions/reorder", $payload, $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
