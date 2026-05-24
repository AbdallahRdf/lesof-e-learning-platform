<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AdminCourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'image_url' => $this->image_path ? Storage::disk('s3_public')->url($this->image_path) : null,
            'duration' => $this->duration,
            'is_premium' => $this->is_premium,
            'has_trial' => $this->when($this->is_premium, $this->has_trial),
            'price' => $this->when($this->is_premium, $this->price),

            'is_published' => $this->is_published,
            'created_at' => $this->created_at->toIso8601String(),
            'deleted_at' => $this->deleted_at ? $this->deleted_at->toIso8601String() : null,

            'tags' => $this->whenHas('tags'),
            'description' => $this->whenHas('description'),
            'requirements' => $this->whenHas('requirements'),
            'skills' => $this->whenHas('skills'),

            'final_test' => $this->whenLoaded('finalTest', function () {
                return [
                    'id' => $this->finalTest->id,
                    'duration' => $this->finalTest->duration,
                    'max_retries' => $this->finalTest->max_retries,
                    'passing_score' => $this->finalTest->passing_score,
                    'questions_count' => $this->finalTest->questions_count,
                ];
            }),

            'sections' => $this->whenLoaded('sections', function () {
                return $this->sections->map(function ($section) {
                    return [
                        'id' => $section->id,
                        'title' => $section->title,
                        'order_index' => $section->order_index,

                        // Conditionally map lessons ONLY if they were eager loaded
                        'lessons' => $section->relationLoaded('lessons') ? $section->lessons->map(function ($lesson) {
                            return [
                                'id' => $lesson->id,
                                'title' => $lesson->title,
                                'resource_type' => $lesson->resource_type,
                                'duration' => $lesson->duration,
                                'order_index' => $lesson->order_index,
                                'is_trial_available' => $lesson->is_trial_available,
                            ];
                        }) : [],
                    ];
                });
            }),
        ];
    }
}