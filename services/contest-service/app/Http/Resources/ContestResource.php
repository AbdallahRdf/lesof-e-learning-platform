<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $accessType = $this->access_type ?? null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'subject' => $this->subject,
            'cover_image' => $this->cover_image ? config('services.media-server.url') . '/' . $this->cover_image : null,
            'duration' => $this->duration,
            'passing_score' => $this->passing_score,
            'max_retries' => $this->whenHas('max_retries'),
            'is_premium' => $this->is_premium,
            'has_trial' => $this->when($this->is_premium, $this->has_trial),
            'price' => $this->when($this->is_premium, $this->price),

            'access_type' => $accessType, // null | 'trial' | 'full'

            'questions_count' => $this->whenHas('questions_count'),
            'tags' => $this->whenHas('tags'),
            'description' => $this->whenHas('description'),
            'requirements' => $this->whenHas('requirements'),
            'covered_topics' => $this->whenHas('covered_topics'),

            'materials' => $this->whenLoaded('materials', function () {
                return $this->materials->map(fn($material) => [
                    'id' => $material->id,
                    'title' => $material->title,
                    'original_filename' => $material->original_filename,
                    'file_size' => $material->file_size,
                    'order_index' => $material->order_index,
                ]);
            }),

            'attempts' => AttemptResource::collection($this->whenLoaded('attempts'))
        ];
    }
}
