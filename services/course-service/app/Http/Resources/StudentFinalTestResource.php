<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentFinalTestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'duration' => $this->duration,
            'max_retries' => $this->max_retries,
            'passing_score' => $this->passing_score,
            'questions' => $this->whenLoaded('questions', function () {
                return $this->questions->map(function ($question) {
                    return [
                        'id' => $question->id,
                        'question_text' => $question->question_text,
                        'question_type' => $question->question_type,
                        'weight' => $question->weight,
                        'order_index' => $question->order_index,
                        'choices' => $question->choices->map(function ($choice) {
                            return [
                                'id' => $choice->id,
                                'choice_text' => $choice->choice_text,
                                'order_index' => $choice->order_index,
                            ];
                        }),
                    ];
                });
            }),
        ];
    }
}
