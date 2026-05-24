<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AdminContestResource extends JsonResource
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
            'slug' => $this->slug,
            'summary' => $this->summary,
            'image_url' => $this->image_path ? Storage::disk('s3_public')->url($this->image_path) : null,
            'duration' => $this->duration,
            'passing_score' => $this->passing_score,
            'max_retries' => $this->whenHas('max_retries'),
            'is_premium' => $this->is_premium,
            'has_trial' => $this->when($this->is_premium, $this->has_trial),
            'price' => $this->when($this->is_premium, $this->price),

            'is_published' => $this->is_published,
            'created_at' => $this->created_at->toIso8601String(),
            'deleted_at' => $this->deleted_at ? $this->deleted_at->toIso8601String() : null,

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
            })
        ];
    }
}
