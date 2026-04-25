<?php

namespace App\Services;

use App\Models\CourseFinalTest;
use App\Models\Question;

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
