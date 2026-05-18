<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttemptAnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question_id' => $this->question_id,
            'choice_id' => $this->choice_id,
            'question_text_snapshot' => $this->question_text_snapshot,
            'choice_text_snapshot' => $this->choice_text_snapshot,
            'is_correct' => $this->is_correct,
        ];
    }
}
