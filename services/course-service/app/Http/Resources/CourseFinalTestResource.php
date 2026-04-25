<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseFinalTestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'duration' => $this->duration,
            'passing_score' => $this->passing_score,
            'questions' => QuestionResource::collection($this->whenLoaded('questions')),
        ];
    }
}
