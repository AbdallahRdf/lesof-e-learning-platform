<?php

namespace Tests;

use App\Enums\AccessSource;
use App\Enums\Role;
use App\Models\Choice;
use App\Models\Contest;
use App\Models\ContestAccess;
use App\Models\Question;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3_private');

        Storage::fake('s3_public');
    }

    protected function getAuthHeaders(?string $userRole = null, ?string $userId = null)
    {
        return [
            'x-user-id' => $userId ?? fake()->uuid(),
            'x-user-role' => $userRole ?? Role::ADMIN->value,
            'x-user-email' => fake()->email(),
            'x-user-first-name' => fake()->firstName(),
            'x-user-last-name' => fake()->lastName(),
        ];
    }

    protected function createContestWithQuestions(int $passingScore = 70, ?int $maxRetries = null): array
    {
        $contest = Contest::factory()->free()->create([
            'passing_score' => $passingScore,
            'duration' => 600,
            'max_retries' => $maxRetries
        ]);

        $q1 = Question::factory()->create([
            'contest_id' => $contest->id,
            'weight' => 2,
            'order_index' => 1,
        ]);
        $q1CorrectChoice = Choice::factory()->create([
            'question_id' => $q1->id,
            'is_correct' => true,
            'order_index' => 1,
        ]);
        $q1WrongChoice = Choice::factory()->create([
            'question_id' => $q1->id,
            'is_correct' => false,
            'order_index' => 2,
        ]);

        $q2 = Question::factory()->create([
            'contest_id' => $contest->id,
            'weight' => 3,
            'order_index' => 2,
        ]);
        $q2CorrectChoice = Choice::factory()->create([
            'question_id' => $q2->id,
            'is_correct' => true,
            'order_index' => 1,
        ]);
        $q2WrongChoice = Choice::factory()->create([
            'question_id' => $q2->id,
            'is_correct' => false,
            'order_index' => 2,
        ]);

        return [
            'contest' => $contest,
            'q1' => $q1,
            'q1_correct' => $q1CorrectChoice,
            'q1_wrong' => $q1WrongChoice,
            'q2' => $q2,
            'q2_correct' => $q2CorrectChoice,
            'q2_wrong' => $q2WrongChoice,
        ];
    }

    protected function createFullAccess(string $userId, string $contestId): ContestAccess
    {
        return ContestAccess::factory()->create([
            'user_id' => $userId,
            'contest_id' => $contestId,
            'source' => AccessSource::PAYMENT,
        ]);
    }

    // -------------------------------------------------------
    // Helper: Append a multi-choice question to an existing test
    // -------------------------------------------------------

    protected function appendMultiChoiceQuestion(string $testId, int $weight = 10): array
    {
        $question = Question::factory()->multipleChoice()->create([
            'contest_id' => $testId,
            'weight' => $weight,
        ]);

        $c1 = Choice::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
        $c2 = Choice::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
        $w1 = Choice::factory()->create(['question_id' => $question->id, 'is_correct' => false]);

        return [
            'question' => $question,
            'c1' => $c1,
            'c2' => $c2,
            'w1' => $w1,
        ];
    }

}
