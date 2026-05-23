<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'duration' => $this->duration,
            'resource_type' => $this->resource_type,
            'resource_url' => $this->signedUrl ?? $this->resource_path,
            'order_index' => $this->order_index,
            'is_trial_available' => $this->is_trial_available,
            'expires_in' => $this->when($this->expires_in, $this->expires_in),
        ];
    }
}
