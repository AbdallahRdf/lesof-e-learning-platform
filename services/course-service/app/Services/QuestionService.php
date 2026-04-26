<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\CourseFinalTest;
use App\Models\Question;
use Illuminate\Validation\ValidationException;

class QuestionService
{
    public function store(CourseFinalTest $test, array $data): Question
    {
        if (!$test->course) {
            abort(404);
        }
        return $test->questions()->create($data);
    }

    public function reorder(CourseFinalTest $test, array $data): void
    {
        if (!$test->course) {
            abort(404);
        }
        Question::setNewOrderByCustomColumn('id', $data['ids']);
    }

    public function update(Question $question, array $data): void
    {
        if (!$question->test->course) {
            abort(404);
        }

        if (
            isset($data['question_type']) &&
            $data['question_type'] !== $question->question_type->value &&
            $data['question_type'] === QuestionType::SINGLE_CHOICE->value &&
            $question->choices()->where('is_correct', true)->count() > 1
        ) {
            throw ValidationException::withMessages([
                'question_type' => 'Cannot downgrade to single choice while multiple correct answers exist. Please fix your choices first.'
            ]);
        }
        $question->update($data);
    }

    public function delete(Question $question): void
    {
        if (!$question->test->course) {
            abort(404);
        }
        $question->delete();
    }
}
