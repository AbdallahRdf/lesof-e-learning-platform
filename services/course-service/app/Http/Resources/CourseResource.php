<?php

namespace App\Http\Resources;

use App\Enums\EnrollmentType;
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
        $enrolled = $this->user_enrolled ?? false;
        $accessType = $this->user_access_type ?? null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'subject' => $this->subject,
            'cover_image' => $this->cover_image ? config('services.media-server.url') . '/' . $this->cover_image : null,
            'duration' => $this->duration,
            'is_premium' => $this->is_premium,
            'has_trial' => $this->when($this->is_premium, $this->has_trial),
            'price' => $this->when($this->is_premium, $this->price),

            'enrollment' => [
                'enrolled' => $enrolled,
                'access_type' => $accessType, // null | 'trial' | 'full'
            ],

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

            'sections' => $this->whenLoaded('sections', function () use ($accessType) {
                return $this->sections->map(function ($section) use ($accessType) {
                    return [
                        'id' => $section->id,
                        'title' => $section->title,
                        'order_index' => $section->order_index,

                        // Conditionally map lessons ONLY if they were eager loaded
                        'lessons' => $section->relationLoaded('lessons') ? $section->lessons->map(function ($lesson) use ($accessType) {

                            $progress = null;
                            if ($lesson->relationLoaded('lessonProgress') && $lesson->lessonProgress->isNotEmpty()) {
                                $firstProgress = $lesson->lessonProgress->first();
                                $progress = [
                                    'last_watched_second' => $firstProgress->last_watched_second,
                                    'completed' => $firstProgress->completed_at !== null,
                                ];
                            }

                            return [
                                'id' => $lesson->id,
                                'title' => $lesson->title,
                                'resource_type' => $lesson->resource_type,
                                'duration' => $lesson->duration,
                                'order_index' => $lesson->order_index,
                                'is_trial_available' => $lesson->is_trial_available,
                                'locked' => $accessType !== EnrollmentType::FULL->value && !$lesson->is_trial_available,
                                'progress' => $progress,
                            ];
                        }) : [],
                    ];
                });
            }),
        ];
    }
}
