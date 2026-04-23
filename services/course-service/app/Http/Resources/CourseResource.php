<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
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
            'subject' => $this->subject,
            'cover_image' => $this->cover_image ? asset('storage/' . $this->cover_image) : null,
            'duration' => $this->duration,
            'is_premium' => $this->is_premium,
            'has_trial' => $this->when($this->is_premium, $this->has_trial),
            'price' => $this->when($this->is_premium, $this->price),

            'tags' => $this->whenHas('tags'),
            'description' => $this->whenHas('description'),
            'requirements' => $this->whenHas('requirements'),
            'skills' => $this->whenHas('skills'),

            'sections' => SectionResource::collection($this->whenLoaded('sections')),
        ];
    }
}
