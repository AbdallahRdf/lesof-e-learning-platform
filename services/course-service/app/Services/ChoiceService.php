<?php

namespace App\Services;

use App\Models\Choice;
use App\Models\Question;

class ChoiceService
{
    public function store(Question $question, array $data): Choice
    {
        if (!$question->test->course) {
            abort(404);
        }
        return $question->choices()->create($data);
    }

    public function reorder(Question $question, array $data): void
    {
        if (!$question->test->course) {
            abort(404);
        }
        Choice::setNewOrderByCustomColumn('id', $data['ids']);
    }

    public function update(Choice $choice, array $data): void
    {
        if (!$choice->question->test->course) {
            abort(404);
        }
        $choice->update($data);
    }

    public function delete(Choice $choice): void
    {
        if (!$choice->question->test->course) {
            abort(404);
        }
        $choice->delete();
    }
}
