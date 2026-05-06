<?php

namespace App\Services;

use App\Enums\EnrollmentType;
use App\Enums\ResourceType;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LessonService
{
    public function show(Lesson $lesson)
    {
        $this->canAccessLesson(Auth::user()->id, $lesson);

        if ($lesson->resource_type === ResourceType::EXTERNAL_LINK) {
            return [
                'type' => $lesson->resource_type->value,
                'url' => $lesson->resource_url,
            ];
        }

        $expires_in = 3600; //  seconds, so 1 hour.

        $signedUrl = $this->generateSignedUrl($lesson->resource_url, $expires_in);

        return [
            'type' => $lesson->resource_type->value, // 'video' or 'pdf'
            'url' => $signedUrl,
            'expires_in' => $expires_in, // so frontend knows when to refresh
        ];
    }

    public function store(Section $section, array $data): Lesson
    {
        if (!$section->course) {
            abort(404);
        }

        $resourceUrl = $this->handleResource($data);

        $lesson = $section->lessons()->create([
            'title' => $data['title'],
            'duration' => $data['duration'],
            'resource_type' => $data['resource_type'],
            'resource_url' => $resourceUrl,
            'is_trial_available' => $data['is_trial_available'] ?? false,
        ]);

        $this->syncCourseDuration($section->course);

        return $lesson;
    }

    public function update(Lesson $lesson, array $data): Lesson
    {
        if (!$lesson->section->course) {
            abort(404);
        }
        $hasNewFile = isset($data['resource_file']);
        $typeChanged = isset($data['resource_type']) && $data['resource_type'] !== $lesson->resource_type->value;

        // If we are uploading a new file, OR changing from a File to a Link, wipe the old file
        if ($hasNewFile || ($typeChanged && $lesson->resource_type !== ResourceType::EXTERNAL_LINK)) {
            $this->deleteResource($lesson);
        }

        // Only process the resource if relevant fields are present
        if ($hasNewFile || isset($data['resource_type']) || isset($data['resource_url'])) {
            $data['resource_url'] = $this->handleResource($data, $lesson);
        }

        $duration = $lesson->duration;

        $lesson->update($data);

        if (isset($data['duration']) && $duration !== $data['duration']) {
            $this->syncCourseDuration($lesson->section->course);
        }

        return $lesson->refresh();
    }

    public function reorder(Section $section, array $data)
    {
        if (!$section->course) {
            abort(404);
        }
        // 1. If a lesson was moved from another section, claim ownership first
        if (isset($data['moved_lesson_id'])) {
            Lesson::where('id', $data['moved_lesson_id'])->update(['section_id' => $section->id]);
        }

        Lesson::setNewOrderByCustomColumn('id', $data['ids']);
    }

    public function delete(Lesson $lesson)
    {
        if (!$lesson->section->course) {
            abort(404);
        }

        $course = $lesson->section->course;
        $this->deleteResource($lesson);
        $lesson->delete();

        $this->syncCourseDuration($course);
    }

    private function canAccessLesson(string $user_id, Lesson $lesson)
    {
        if (!$lesson->section->course) {
            abort(404, "Course not found.");
        }

        $enrollment = Enrollment::where('user_id', $user_id)
            ->where('course_id', $lesson->section->course_id)
            ->first();

        if (!$enrollment) {
            abort(403, "You need to enroll in this course to access the lesson");
        }

        if ($enrollment->enrollment_type !== EnrollmentType::FULL && !$lesson->is_trial_available) {
            abort(403, "You need to purchase the course to access this lesson");
        }
    }

    private function generateSignedUrl(string $path, int $expires_in): string
    {
        $expires = now()->addSeconds($expires_in)->timestamp;
        $uri = "/lessons/" . ltrim($path, '/');
        $secret = config('services.media-secret');

        $rawHash = md5($expires . $uri . " " . $secret, true);

        // base64url without padding
        $signature = rtrim(strtr(base64_encode($rawHash), '+/', '-_'), '=');

        $streamUrl = config('services.media-server.url') . $uri . '?expires=' . $expires . '&sig=' . $signature;

        return $streamUrl;
    }

    private function handleResource(array $data, ?Lesson $lesson = null): ?string
    {
        $type = isset($data['resource_type']) ? ResourceType::from($data['resource_type']) : ($lesson?->resource_type);

        if ($type === ResourceType::EXTERNAL_LINK) {
            return $data['resource_url'] ?? ($lesson?->resource_url);
        }

        if (isset($data['resource_file'])) {
            return $data['resource_file']->store($type->fileStoragePath(), 'local');
        }

        return $lesson?->resource_url;
    }

    private function deleteResource(Lesson $lesson)
    {
        if ($lesson->resource_type !== ResourceType::EXTERNAL_LINK && $lesson->resource_url) {
            if (Storage::disk('local')->exists($lesson->resource_url)) {
                Storage::disk('local')->delete($lesson->resource_url);
            }
        }
    }

    private function syncCourseDuration(Course $course): void
    {
        // Sum all lessons across all sections of the course
        $totalSeconds = Lesson::whereIn('section_id', function ($query) use ($course) {
            $query->select('id')->from('sections')->where('course_id', $course->id);
        })->sum('duration');

        $course->update(['duration' => $totalSeconds]);
    }
}
