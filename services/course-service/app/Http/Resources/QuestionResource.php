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
            'question_text' => $this->question_text,
            'weight' => $this->weight,
            'order_index' => $this->order_index,
            'choices' => ChoiceResource::collection($this->whenLoaded('choices')),
        ];
    }
}
