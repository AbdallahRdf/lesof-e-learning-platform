<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Choice;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

class ChoiceService
{
    public function store(Question $question, array $data): Choice
    {
        if (!$question->test->course) {
            abort(404);
        }

        return DB::transaction(function () use ($question, $data) {
            if ($data['is_correct'] && $question->question_type !== QuestionType::MULTIPLE_CHOICE) {
                $question->choices()->where('is_correct', true)->update(['is_correct' => false]);
            }

            return $question->choices()->create($data);
        });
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

        DB::transaction(function () use ($choice, $data) {
            if (
                isset($data['is_correct']) &&
                $data['is_correct'] &&
                !$choice->is_correct &&
                $choice->question->question_type !== QuestionType::MULTIPLE_CHOICE
            ) {
                $choice->question->choices()->where('is_correct', true)->update(['is_correct' => false]);
            }
            $choice->update($data);
        });
    }

    public function delete(Choice $choice): void
    {
        if (!$choice->question->test->course) {
            abort(404);
        }
        $choice->delete();
    }
}
