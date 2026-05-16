<?php

namespace Tests\Feature\Question;

use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetQuestionsTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // GET /api/contests/{contest}/questions
    // -------------------------

    public function test_admin_can_view_questions_of_a_contest_with_choices(): void
    {
        $data = $this->createContestWithQuestions();

        $response = $this->getJson("/api/contests/{$data['contest']->slug}/questions", $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'question_text',
                        'question_type',
                        'weight',
                        'is_trial_available',
                        'order_index',
                        'choices' => ['*' => ['id', 'choice_text', 'is_correct', 'order_index']]
                    ]
                ]
            ]);
    }

    public function test_user_cannot_view_questions_of_a_contest(): void
    {
        $data = $this->createContestWithQuestions();

        $response = $this->getJson("/api/contests/{$data['contest']->slug}/questions", $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_cannot_view_questions_of_a_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $response = $this->getJson("/api/contests/{$contest->slug}/questions", $this->getAuthHeaders());

        $response->assertStatus(404);
    }

}
