<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'choice_text' => $this->choice_text,
            'is_correct' => $this->is_correct,
            'order_index' => $this->order_index,
        ];
    }
}
