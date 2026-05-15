<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'is_trial_available' => $this->is_trial_available,
            'question_text' => $this->question_text,
            'question_type' => $this->question_type,
            'weight' => $this->weight,
            'order_index' => $this->order_index,
            'choices' => ChoiceResource::collection($this->whenLoaded('choices')),
        ];
    }
}
